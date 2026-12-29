@php
    $allowRoot = $allowRoot ?? false;
    $selectedId = $selectedId ?? null;
    $foldersList = $treeFolders ?? [];

    $byParent = [];
    foreach ($foldersList as $n) {
        $pid = (int) ($n['folder']->parent_id ?? 0);
        $byParent[$pid][] = $n;
    }

    $renderNodes = function (int $parentId, int $depth) use (&$renderNodes, $byParent, $pickerId, $selectedId): string {
        $items = $byParent[$parentId] ?? [];
        if (empty($items)) {
            return '';
        }

        $html = '';
        foreach ($items as $node) {
            $f = $node['folder'];
            $childrenHtml = $renderNodes((int) $f->id, $depth + 1);
            $hasChildren = $childrenHtml !== '';
            $isSelected = (string) $selectedId === (string) $f->id;
            $padLeft = 8 + ($depth * 16);

            $html .= '<div class="tree-node">';
            $html .= '<div data-tree-picker="' . e($pickerId) . '" data-folder-id="' . e($f->id) . '" data-folder-name="' . e($f->name) . '" style="padding-left:' . $padLeft . 'px" class="tree-row flex items-center justify-between pr-2.5 py-1.5 rounded-xl cursor-pointer transition ' . ($isSelected ? 'bg-zinc-100 text-zinc-900 font-semibold ring-1 ring-zinc-200/80' : 'text-zinc-600 hover:bg-zinc-100/70 hover:text-zinc-900') . '" onclick="selectTreePickerNode(\'' . e($pickerId) . '\', \'' . e($f->id) . '\', this)">';
            $html .= '<span class="flex items-center gap-1.5 min-w-0">';

            if ($hasChildren) {
                $html .= '<button type="button" onclick="event.stopPropagation(); toggleTreeBranch(this)" class="tree-chevron p-0.5 rounded hover:bg-zinc-200/60 text-zinc-400 transition-transform duration-150 rotate-90 cursor-pointer" title="Buka/Tutup Subfolder">';
                $html .= '<svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>';
                $html .= '</button>';
            } else {
                $html .= '<span class="w-4 shrink-0"></span>';
            }

            $html .= '<svg class="w-4 h-4 shrink-0 text-amber-500" fill="currentColor" viewBox="0 0 20 20"><path d="M2 6a2 2 0 012-2h5l2 2h5a2 2 0 012 2v6a2 2 0 01-2 2H4a2 2 0 01-2-2V6z"/></svg>';
            $html .= '<span class="truncate text-xs">' . e($f->name) . '</span>';
            $html .= '</span>';
            $html .= '<span class="text-[10px] px-2 py-0.5 rounded-full bg-zinc-200/70 text-zinc-700 shrink-0 ml-2">' . e($f->division) . '</span>';
            $html .= '</div>';

            if ($hasChildren) {
                $html .= '<div class="tree-children space-y-0.5 mt-0.5">' . $childrenHtml . '</div>';
            }

            $html .= '</div>';
        }

        return $html;
    };
@endphp

<input type="hidden" id="{{ $pickerId }}-input" name="{{ $inputName }}" value="{{ $selectedId ?? '' }}" {{ $allowRoot ? '' : 'required' }}>
<div id="{{ $pickerId }}-box" class="rounded-xl border border-zinc-200 bg-zinc-50/40 p-2 max-h-52 overflow-y-auto space-y-0.5 text-xs">
    @if($allowRoot)
        <div data-tree-picker="{{ $pickerId }}" data-folder-id=""
             onclick="selectTreePickerNode('{{ $pickerId }}', '', this)"
             class="tree-row flex items-center gap-2 px-2.5 py-1.5 rounded-xl cursor-pointer transition {{ empty($selectedId) ? 'bg-zinc-100 text-zinc-900 font-semibold ring-1 ring-zinc-200/80' : 'text-zinc-600 hover:bg-zinc-100/70 hover:text-zinc-900' }}">
            <svg class="w-4 h-4 shrink-0 text-zinc-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/></svg>
            <span>Root Kantor (Folder Utama)</span>
        </div>
    @endif

    {!! $renderNodes(0, 0) !!}
</div>
