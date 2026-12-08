<?php

namespace App\Support;

use App\Models\Addon;
use App\Models\Package;
use Illuminate\Support\Collection;

/**
 * Keranjang disimpan di session.
 * Item: ['kind' => package|addon|upgrade, 'package_id'?, 'addon_id'?, 'qty'?, 'target_order_id'?, 'target_code'?, 'from_package_id'?]
 */
class Cart
{
    private const KEY = 'umkmgo.cart';

    public function raw(): array
    {
        return session(self::KEY, []);
    }

    private function save(array $items): void
    {
        session([self::KEY => array_values($items)]);
    }

    public function count(): int
    {
        return count($this->raw());
    }

    public function clear(): void
    {
        session()->forget(self::KEY);
    }

    public function packageId(): ?int
    {
        foreach ($this->raw() as $i) {
            if ($i['kind'] === 'package') {
                return (int) $i['package_id'];
            }
        }
        return null;
    }

    /** Satu pesanan hanya untuk satu paket: paket lama diganti. */
    public function setPackage(int $packageId, array $addonIds = []): void
    {
        $items = array_filter($this->raw(), fn ($i) => $i['kind'] !== 'package');
        array_unshift($items, ['kind' => 'package', 'package_id' => $packageId]);
        $this->save($items);
        foreach ($addonIds as $a) {
            $this->addAddon((int) $a);
        }
    }

    public function addAddon(int $addonId, int $qty = 1, ?int $targetOrderId = null, ?string $targetCode = null): void
    {
        $items = $this->raw();
        foreach ($items as $i) {
            if ($i['kind'] === 'addon' && (int) $i['addon_id'] === $addonId && ($i['target_order_id'] ?? null) === $targetOrderId) {
                return; // sudah ada
            }
        }
        $items[] = ['kind' => 'addon', 'addon_id' => $addonId, 'qty' => max(1, $qty), 'target_order_id' => $targetOrderId, 'target_code' => $targetCode];
        $this->save($items);
    }

    public function setTargetedAddon(int $addonId, int $qty, int $targetOrderId, string $targetCode): void
    {
        $items = array_filter($this->raw(), fn ($i) => ! ($i['kind'] === 'addon' && (int) $i['addon_id'] === $addonId && ($i['target_order_id'] ?? null) === $targetOrderId));
        $items[] = ['kind' => 'addon', 'addon_id' => $addonId, 'qty' => max(1, $qty), 'target_order_id' => $targetOrderId, 'target_code' => $targetCode];
        $this->save($items);
    }

    public function addUpgrade(int $fromPackageId, int $toPackageId, int $targetOrderId, string $targetCode): void
    {
        $items = array_filter($this->raw(), fn ($i) => ! ($i['kind'] === 'upgrade' && ($i['target_order_id'] ?? null) === $targetOrderId));
        $items[] = ['kind' => 'upgrade', 'from_package_id' => $fromPackageId, 'package_id' => $toPackageId, 'target_order_id' => $targetOrderId, 'target_code' => $targetCode];
        $this->save($items);
    }

    public function remove(int $index): ?array
    {
        $items = $this->raw();
        $removed = $items[$index] ?? null;
        unset($items[$index]);
        $this->save($items);
        return $removed;
    }

    public function setQty(int $index, int $qty): void
    {
        $items = $this->raw();
        if (isset($items[$index]) && $items[$index]['kind'] === 'addon') {
            $items[$index]['qty'] = min(12, max(1, $qty));
        }
        $this->save($items);
    }

    /** Baris keranjang yang sudah di-resolve ke model + harga. Item yang datanya hilang dilewati. */
    public function lines(): Collection
    {
        $raw = $this->raw();
        $packages = Package::whereIn('id', collect($raw)->pluck('package_id')->merge(collect($raw)->pluck('from_package_id'))->filter())->get()->keyBy('id');
        $addons = Addon::whereIn('id', collect($raw)->pluck('addon_id')->filter())->get()->keyBy('id');

        return collect($raw)->map(function ($i, $idx) use ($packages, $addons) {
            if ($i['kind'] === 'package' && ($p = $packages->get($i['package_id']))) {
                return ['index' => $idx, 'kind' => 'package', 'model' => $p, 'name' => 'Paket '.$p->name,
                    'desc' => implode(' · ', array_slice($p->features, 0, 3)), 'icon' => 'layout', 'unit_price' => $p->price,
                    'qty' => 1, 'total' => $p->price, 'monthly' => false, 'target' => null];
            }
            if ($i['kind'] === 'upgrade' && ($to = $packages->get($i['package_id'])) && ($from = $packages->get($i['from_package_id']))) {
                $diff = max(0, $to->price - $from->price);
                return ['index' => $idx, 'kind' => 'upgrade', 'model' => $to, 'name' => "Upgrade {$from->name} → {$to->name}",
                    'desc' => "Untuk pesanan {$i['target_code']}. Anda membayar selisih harga paket.", 'icon' => 'trend',
                    'unit_price' => $diff, 'qty' => 1, 'total' => $diff, 'monthly' => false, 'target' => $i['target_order_id']];
            }
            if ($i['kind'] === 'addon' && ($a = $addons->get($i['addon_id']))) {
                $qty = max(1, (int) ($i['qty'] ?? 1));
                return ['index' => $idx, 'kind' => 'addon', 'model' => $a, 'name' => $a->name,
                    'desc' => ($i['target_code'] ?? null ? "Untuk {$i['target_code']} · " : '').$a->description, 'icon' => $a->icon,
                    'unit_price' => $a->price, 'qty' => $qty, 'total' => $a->price * $qty, 'monthly' => $a->isMonthly(),
                    'target' => $i['target_order_id'] ?? null];
            }
            return null;
        })->filter()->values();
    }

    public function total(): int
    {
        return (int) $this->lines()->sum('total');
    }

    /** Layanan tambahan tanpa paket hanya boleh bila ditujukan ke website yang sudah ada. */
    public function blocked(): bool
    {
        $lines = $this->lines();
        return $lines->isNotEmpty() && ! $lines->contains(fn ($l) => $l['kind'] === 'package' || $l['target']);
    }
}
