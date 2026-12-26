<?php

namespace App\Http\Controllers;

use App\Enums\AssetType;
use App\Models\Account;
use App\Models\AssetAccount;
use App\Services\AssetService;
use App\Services\MarketData\MarketPriceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AssetController extends Controller
{
    public function __construct(private AssetService $assetService) {}

    /**
     * Display a listing of the assets and portfolio overview.
     */
    public function index(Request $request): Response
    {
        $overview = $this->assetService->getPortfolioOverview($request->user()->id);

        return Inertia::render('Assets/Index', [
            'overview' => $overview,
        ]);
    }

    /**
     * Show the form for creating a new asset account.
     */
    public function create(Request $request): Response
    {
        $types = array_map(function (AssetType $type) {
            return [
                'value' => $type->value,
                'label' => $type->label(),
                'color' => $type->color(),
                'is_investment' => $type->isInvestment(),
                'is_valued_manually' => $type->isValuedManually(),
                'precision' => $type->quantityPrecision(),
            ];
        }, AssetType::cases());

        $accounts = Account::where('user_id', $request->user()->id)
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name', 'type', 'current_balance']);

        return Inertia::render('Assets/Create', [
            'assetTypes' => $types,
            'accounts' => $accounts,
        ]);
    }

    /**
     * Store a newly created asset account in storage.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'max:100',
                Rule::unique('asset_accounts')
                    ->where(fn ($query) => $query->where('user_id', $request->user()->id))
                    ->whereNull('deleted_at'),
            ],
            'type' => ['required', Rule::enum(AssetType::class)],
            'platform' => ['nullable', 'string', 'max:100'],
            'ticker' => ['nullable', 'string', 'max:20'],
            'currency' => ['nullable', 'string', 'size:3'],
            'quantity' => ['nullable', 'numeric', 'min:0'],
            'avg_purchase_price' => ['nullable', 'numeric', 'min:0'],
            'current_price' => ['nullable', 'numeric', 'min:0'],
            'manual_value' => ['nullable', 'numeric', 'min:0'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $validated['user_id'] = $request->user()->id;

        $asset = $this->assetService->createAsset($validated);

        return redirect()->route('assets.show', $asset->id)
            ->with('status', 'Asset successfully added to portfolio.');
    }

    /**
     * Display the specified asset account.
     */
    public function show(Request $request, string $id): Response
    {
        $asset = AssetAccount::where('id', $id)
            ->where('user_id', $request->user()->id)
            ->with(['transactions' => function ($query) {
                $query->orderBy('created_at', 'desc')->with('transaction');
            }])
            ->firstOrFail();

        $accounts = Account::where('user_id', $request->user()->id)
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name', 'type', 'current_balance']);

        return Inertia::render('Assets/Show', [
            'asset' => $asset,
            'accounts' => $accounts,
        ]);
    }

    /**
     * Show the form for editing the specified asset.
     */
    public function edit(Request $request, string $id): Response
    {
        $asset = AssetAccount::where('id', $id)
            ->where('user_id', $request->user()->id)
            ->firstOrFail();

        return Inertia::render('Assets/Edit', [
            'asset' => $asset,
        ]);
    }

    /**
     * Update the specified asset in storage.
     */
    public function update(Request $request, string $id): RedirectResponse
    {
        $asset = AssetAccount::where('id', $id)
            ->where('user_id', $request->user()->id)
            ->firstOrFail();

        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'max:100',
                Rule::unique('asset_accounts')
                    ->where(fn ($query) => $query->where('user_id', $request->user()->id))
                    ->ignore($asset->id)
                    ->whereNull('deleted_at'),
            ],
            'platform' => ['nullable', 'string', 'max:100'],
            'ticker' => ['nullable', 'string', 'max:20'],
            'currency' => ['nullable', 'string', 'size:3'],
            'quantity' => ['nullable', 'numeric', 'min:0'],
            'avg_purchase_price' => ['nullable', 'numeric', 'min:0'],
            'current_price' => ['nullable', 'numeric', 'min:0'],
            'manual_value' => ['nullable', 'numeric', 'min:0'],
            'is_active' => ['boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $this->assetService->updateAsset($asset, $validated);

        return redirect()->route('assets.show', $asset->id)
            ->with('status', 'Asset details updated.');
    }

    /**
     * Fast update for current market price.
     */
    public function updatePrice(Request $request, string $id): RedirectResponse
    {
        $asset = AssetAccount::where('id', $id)
            ->where('user_id', $request->user()->id)
            ->firstOrFail();

        $validated = $request->validate([
            'current_price' => ['required', 'numeric', 'min:0'],
        ]);

        $this->assetService->updateCurrentPrice($asset, (float) $validated['current_price']);

        return back()->with('status', 'Market price updated successfully.');
    }

    /**
     * Automatically fetch & sync latest market price for a single asset.
     */
    public function syncPrice(Request $request, string $id, MarketPriceService $marketPriceService): RedirectResponse
    {
        $asset = AssetAccount::where('id', $id)
            ->where('user_id', $request->user()->id)
            ->firstOrFail();

        $result = $marketPriceService->syncAsset($asset);

        $sourceLabel = match ($result['source']) {
            'indodax' => 'Indodax',
            'coingecko' => 'CoinGecko',
            'yahoo' => 'Yahoo Finance',
            default => (string) ($result['source'] ?? ''),
        };

        if ($result['status'] === 'updated') {
            $formattedPrice = number_format((float) $result['price'], 0, ',', '.');
            $message = "Harga {$asset->ticker} diperbarui menjadi Rp {$formattedPrice} ({$sourceLabel}).";
            Inertia::flash('toast', ['type' => 'success', 'message' => $message]);

            return back()->with('status', $message);
        }

        if ($result['status'] === 'skipped') {
            $message = (string) ($result['reason'] ?? 'Aset ini menggunakan pembaruan harga manual.');
            Inertia::flash('toast', ['type' => 'info', 'message' => $message]);

            return back()->with('status', $message);
        }

        $message = "Gagal mengambil harga {$asset->ticker}. Harga sebelumnya tetap dipertahankan.";
        Inertia::flash('toast', ['type' => 'warning', 'message' => $message]);

        return back()->with('status', $message);
    }

    /**
     * Automatically fetch & sync latest market prices for all eligible assets in user's portfolio.
     */
    public function syncPrices(Request $request, MarketPriceService $marketPriceService): RedirectResponse
    {
        $summary = $marketPriceService->syncPortfolioForUser($request->user()->id);

        if ($summary['eligible'] === 0) {
            $message = 'Tidak ada aset kripto/saham berticker yang dapat disinkronkan otomatis.';
            Inertia::flash('toast', ['type' => 'info', 'message' => $message]);

            return back()->with('status', $message);
        }

        if ($summary['updated'] > 0 && $summary['failed'] === 0) {
            $message = "{$summary['updated']} harga aset berhasil diperbarui otomatis.";
            Inertia::flash('toast', ['type' => 'success', 'message' => $message]);

            return back()->with('status', $message);
        }

        if ($summary['updated'] > 0) {
            $message = "{$summary['updated']} harga aset diperbarui, {$summary['failed']} gagal diambil.";
            Inertia::flash('toast', ['type' => 'warning', 'message' => $message]);

            return back()->with('status', $message);
        }

        $message = "Gagal mengambil harga pasar untuk {$summary['failed']} aset. Coba lagi nanti atau perbarui manual.";
        Inertia::flash('toast', ['type' => 'error', 'message' => $message]);

        return back()->with('status', $message);
    }

    /**
     * Export user's portfolio assets as UTF-8 BOM CSV.
     */
    public function export(Request $request): StreamedResponse
    {
        $userTimezone = $request->user()->timezone ?: config('app.timezone', 'Asia/Jakarta');

        $assets = AssetAccount::where('user_id', $request->user()->id)
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        $filename = 'finova-portofolio-'.now($userTimezone)->format('Y-m-d').'.csv';

        $sanitize = static function (?string $value): string {
            $str = (string) ($value ?? '');
            if ($str !== '' && in_array($str[0], ['=', '+', '-', '@'], true)) {
                return "'".$str;
            }

            return $str;
        };

        return response()->streamDownload(function () use ($assets, $sanitize, $userTimezone) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, [
                'Nama',
                'Jenis',
                'Platform',
                'Ticker',
                'Mata Uang',
                'Jumlah',
                'Harga Rata-rata',
                'Harga Saat Ini',
                'Nilai Saat Ini (IDR)',
                'Modal Dasar (IDR)',
                'Untung/Rugi (IDR)',
                'Untung/Rugi (%)',
                'Pembaruan Terakhir',
                'Status',
                'Catatan',
            ]);

            foreach ($assets as $asset) {
                $typeLabel = match ($asset->type) {
                    AssetType::STOCK => 'Saham',
                    AssetType::MUTUAL_FUND => 'Reksa Dana',
                    AssetType::CRYPTO => 'Kripto',
                    AssetType::GOLD => 'Emas & Logam Mulia',
                    AssetType::OTHER_INVESTMENT => 'Investasi Lainnya',
                    AssetType::PROPERTY => 'Properti',
                    AssetType::VEHICLE => 'Kendaraan',
                    AssetType::OTHER_ASSET => 'Aset Lainnya',
                };

                fputcsv($out, [
                    $sanitize($asset->name),
                    $typeLabel,
                    $sanitize($asset->platform),
                    $sanitize($asset->ticker),
                    $asset->currency ?: 'IDR',
                    $asset->isManualValued() ? '1' : (rtrim(rtrim((string) $asset->quantity, '0'), '.') ?: '0'),
                    $asset->isManualValued() ? (int) $asset->cost_basis : (float) $asset->avg_purchase_price,
                    $asset->isManualValued() ? (int) $asset->manual_value : (float) $asset->current_price,
                    (int) $asset->current_value,
                    (int) $asset->cost_basis,
                    (int) $asset->unrealized_pnl,
                    (float) $asset->unrealized_pnl_percentage,
                    $asset->last_price_update?->copy()->setTimezone($userTimezone)->format('Y-m-d H:i') ?? '',
                    $asset->is_active ? 'Aktif' : 'Nonaktif',
                    $sanitize($asset->notes),
                ]);
            }

            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * Record a purchase transaction for this asset.
     */
    public function buy(Request $request, string $id): RedirectResponse
    {
        $asset = AssetAccount::where('id', $id)
            ->where('user_id', $request->user()->id)
            ->firstOrFail();

        $validated = $request->validate([
            'source_account_id' => [
                'required',
                Rule::exists('accounts', 'id')->where(fn ($q) => $q->where('user_id', $request->user()->id)->where('is_active', true)),
            ],
            'quantity' => ['required', 'numeric', 'min:0.00000001'],
            'price_per_unit' => ['required', 'numeric', 'min:0.01'],
            'fees' => ['nullable', 'integer', 'min:0'],
            'date' => ['nullable', 'date'],
            'description' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $validated['user_id'] = $request->user()->id;
        $validated['asset_account_id'] = $asset->id;

        $this->assetService->recordPurchase($validated);

        return back()->with('status', 'Purchase transaction recorded successfully.');
    }

    /**
     * Record a sale transaction for this asset.
     */
    public function sell(Request $request, string $id): RedirectResponse
    {
        $asset = AssetAccount::where('id', $id)
            ->where('user_id', $request->user()->id)
            ->firstOrFail();

        $maxQty = (float) $asset->quantity;

        $validated = $request->validate([
            'destination_account_id' => [
                'required',
                Rule::exists('accounts', 'id')->where(fn ($q) => $q->where('user_id', $request->user()->id)->where('is_active', true)),
            ],
            'quantity' => ['required', 'numeric', 'min:0.00000001', "max:{$maxQty}"],
            'price_per_unit' => ['required', 'numeric', 'min:0.01'],
            'fees' => ['nullable', 'integer', 'min:0'],
            'date' => ['nullable', 'date'],
            'description' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $validated['user_id'] = $request->user()->id;
        $validated['asset_account_id'] = $asset->id;

        $this->assetService->recordSale($validated);

        return back()->with('status', 'Sale transaction recorded successfully.');
    }

    /**
     * Remove the specified asset from portfolio.
     */
    public function destroy(Request $request, string $id): RedirectResponse
    {
        $asset = AssetAccount::where('id', $id)
            ->where('user_id', $request->user()->id)
            ->firstOrFail();

        $this->assetService->deleteAsset($asset);

        return redirect()->route('assets.index')
            ->with('status', 'Asset removed from portfolio.');
    }
}
