<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class OfficeFolder extends Model
{
    protected $fillable = [
        'parent_id',
        'name',
        'slug',
        'division',
        'sort_order',
        'description',
        'created_by',
    ];

    private static bool $sortOrderChecked = false;

    public static function ensureSortOrderColumn(): void
    {
        if (self::$sortOrderChecked) {
            return;
        }
        if (!\Illuminate\Support\Facades\Schema::hasColumn('office_folders', 'sort_order')) {
            \Illuminate\Support\Facades\Schema::table('office_folders', function (\Illuminate\Database\Schema\Blueprint $table) {
                $table->integer('sort_order')->default(0)->after('division');
            });
        }
        self::$sortOrderChecked = true;
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(OfficeFolder::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(OfficeFolder::class, 'parent_id')->orderBy('name');
    }

    public function files(): HasMany
    {
        return $this->hasMany(OfficeFile::class, 'folder_id')->latest();
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'created_by');
    }

    /**
     * Return ordered ancestors from root down to this folder (inclusive).
     *
     * @return array<int, OfficeFolder>
     */
    public function ancestors(): array
    {
        $chain = [];
        $cursor = $this;
        $guard = 0;

        while ($cursor && $guard < 20) {
            array_unshift($chain, $cursor);
            $cursor = $cursor->parent_id ? $cursor->parent()->first() : null;
            $guard++;
        }

        return $chain;
    }

    /**
     * Build a flattened hierarchical tree for dropdowns and left-pane explorer.
     *
     * @return array<int, array{folder: OfficeFolder, depth: int, path: string}>
     */
    public static function flatTree(?string $division = null, bool $withFiles = false): array
    {
        static::ensureSortOrderColumn();

        $query = static::withCount(['files', 'children'])
            ->orderBy('sort_order')
            ->orderBy('name');

        if ($withFiles) {
            $query->with(['files' => fn ($q) => $q->orderBy('original_name')]);
        }

        if ($division !== null && $division !== '') {
            $query->where('division', $division);
        }

        $all = $query->get();
        $byParent = $all->groupBy(fn (OfficeFolder $f) => $f->parent_id ?? 0);

        $result = [];
        $walk = function (int|string $parentKey, int $depth, string $prefix) use (&$walk, $byParent, &$result): void {
            foreach ($byParent->get($parentKey, collect()) as $folder) {
                $path = $prefix === '' ? $folder->name : "{$prefix} / {$folder->name}";
                $result[] = [
                    'folder' => $folder,
                    'depth' => $depth,
                    'path' => $path,
                ];
                $walk($folder->id, $depth + 1, $path);
            }
        };

        $walk(0, 0, '');

        return $result;
    }

    /**
     * Ensure standard "Laporan Kantor / Laporan Kehadiran" hierarchy exists ONLY when no folders exist yet.
     */
    public static function ensureDefaultLaporanHierarchy(?int $adminId = null): ?self
    {
        if (static::count() > 0) {
            return static::where('name', 'Laporan Kehadiran')->first() ?? static::orderBy('id')->first();
        }

        $root = static::create([
            'parent_id' => null,
            'name' => 'Laporan Kantor',
            'slug' => 'laporan-kantor-' . Str::lower(Str::random(4)),
            'division' => 'HRD',
            'description' => 'Arsip laporan operasional & unit bisnis untuk Owner',
            'created_by' => $adminId,
        ]);

        return static::create([
            'parent_id' => $root->id,
            'name' => 'Laporan Kehadiran',
            'slug' => 'laporan-kehadiran-' . Str::lower(Str::random(4)),
            'division' => 'HRD',
            'description' => 'Arsip laporan kehadiran karyawan yang telah diterima kantor',
            'created_by' => $adminId,
        ]);
    }
}
