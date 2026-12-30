<?php
/**
 * REUSABLE AJAX CRUD SCREEN. One config array per module page; the table, search, filters,
 * pagination, add/edit/view modals and delete are all handled by assets/js/crud.js talking to api/<module>/*.
 *
 * crud_render([
 *   'module'    => 'users',                 // controllers/users.php + permission prefix "users."
 *   'title'     => 'User',
 *   'label_key' => 'full_name',             // shown in the delete confirmation
 *   'columns'   => [ ['key'=>..., 'label'=>..., 'type'=>'text|status|money|date|avatar|pill', 'sub'=>.., 'image'=>..] ],
 *   'filters'   => [ 'role' => ['Admin', ...] ],           // sent to list.php as ?role=
 *   'fields'    => [ ['name','label','type'(text|email|tel|number|date|password|select|textarea|file),'options','required','col','add_only','hint'] ],
 *   'view'      => [ ... columns shown in the View modal (defaults to 'columns') ],
 *   'extra'     => [ ['key','icon','title','class','perm','endpoint'(file in api/<module>/), 'confirm','when'=>['field','in'],'params'=>[], 'event'=>true] ],
 *   'self_id'   => 5, 'no_self' => ['delete','toggle'],    // hide those actions on the logged-in user's own row
 * ]);
 */
function crud_field(array $f): string
{
    $name = e($f['name']); $type = $f['type'] ?? 'text';
    $req  = !empty($f['required']) ? 'required' : '';
    $col  = (int)($f['col'] ?? 6);
    $ph   = isset($f['placeholder']) ? e($f['placeholder']) : '';
    $phAttr = $ph !== '' ? 'placeholder="' . $ph . '"' : '';
    $addOnly = !empty($f['add_only']) ? 'data-add-only="1"' : '';
    $hint = !empty($f['hint']) ? '<div class="form-text">' . e($f['hint']) . '</div>' : '';
    $h = '<div class="col-md-' . $col . '"><label class="form-label" for="f_' . $name . '">' . e($f['label']) . '</label>';

    if ($type === 'select') {
        $h .= '<select class="form-select" id="f_' . $name . '" name="' . $name . '" ' . $req . '><option value="">' . ($ph !== '' ? $ph : 'Select...') . '</option>';
        $opts = $f['options'] ?? [];
        $isList = $opts === [] || array_keys($opts) === range(0, count($opts) - 1);
        foreach ($opts as $k => $label) {
            $h .= '<option value="' . e($isList ? $label : $k) . '">' . e($label) . '</option>';
        }
        $h .= '</select>';
    } elseif ($type === 'textarea') {
        $h .= '<textarea class="form-control" id="f_' . $name . '" name="' . $name . '" rows="3" ' . $phAttr . ' ' . $req . '></textarea>';
    } elseif ($type === 'file') {
        $h .= '<div class="d-flex align-items-center gap-3"><img class="file-preview d-none" alt="" id="prev_' . $name . '">'
            . '<div class="flex-grow-1"><input type="file" class="form-control" id="f_' . $name . '" name="' . $name . '" accept="image/jpeg,image/png,image/webp" data-preview="#prev_' . $name . '">'
            . '<div class="form-check mt-1 remove-wrap d-none"><input class="form-check-input" type="checkbox" name="remove_' . $name . '" value="1" id="rm_' . $name . '">'
            . '<label class="form-check-label small" for="rm_' . $name . '">Remove current picture</label></div></div></div>';
    } else {
        $step = $type === 'number' ? 'step="' . e($f['step'] ?? '0.01') . '" min="0"' : '';
        $list = !empty($f['list']) ? 'list="dl_' . $name . '"' : '';
        $h .= '<input type="' . e($type) . '" class="form-control" id="f_' . $name . '" name="' . $name . '" ' . $req . ' ' . $step . ' ' . $addOnly . ' ' . $list . ' ' . $phAttr . ' autocomplete="off">';
        if (!empty($f['list'])) {
            $h .= '<datalist id="dl_' . $name . '">';
            foreach ($f['list'] as $o) $h .= '<option value="' . e($o) . '">';
            $h .= '</datalist>';
        }
    }
    return $h . $hint . '<div class="invalid-feedback">This field is required.</div></div>';
}

function crud_render(array $c): void
{
    $mod = $c['module'];
    $file = API_URL . '/' . $mod . '.php?action=';     // controllers/<module>.php
    $name = $c['title'];                               // Customer, Room, User...

    $extra = [];
    foreach (($c['extra'] ?? []) as $x) {
        $x['allowed']  = can($x['perm']);
        $x['endpoint'] = isset($x['endpoint']) ? $file . $x['endpoint'] : null;
        unset($x['perm']);
        if ($x['allowed']) $extra[] = $x;
    }
    $cfg = [
        'title' => $c['title'], 'labelKey' => $c['label_key'], 'base' => FRONTEND_URL,
        'api'   => ['list' => $file . 'readAll', 'create' => $file . 'create' . $name,
                    'update' => $file . 'update' . $name, 'delete' => $file . 'delete' . $name],
        'perms' => ['create' => can("$mod.create"), 'edit' => can("$mod.edit"), 'delete' => can("$mod.delete")],
        'columns' => $c['columns'], 'view' => $c['view'] ?? $c['columns'], 'filters' => [],
        'extra' => $extra, 'selfId' => $c['self_id'] ?? null, 'noSelf' => $c['no_self'] ?? [],
    ];
    foreach (($c['filters'] ?? []) as $key => $opt) {
        $label = $opt['label'] ?? ucfirst(str_replace('_', ' ', $key));
        $cfg['filters'][] = ['key' => $key, 'label' => $label, 'options' => $opt['options'] ?? $opt];
    }
    ?>
    <div class="panel">
      <div class="panel-toolbar">
        <div class="toolbar-search"><i class="bi bi-search"></i>
          <input type="search" id="crudSearch" class="form-control" placeholder="Search <?= e(strtolower($c['title'])) ?>s..." aria-label="Search"></div>
        <?php foreach ($cfg['filters'] as $f): ?>
          <select class="form-select toolbar-filter crud-filter" data-key="<?= e($f['key']) ?>" aria-label="Filter by <?= e($f['label']) ?>">
            <option value="">All <?= e($f['label']) ?></option>
            <?php foreach ($f['options'] as $k => $o): $isList = array_keys($f['options']) === range(0, count($f['options']) - 1); ?>
              <option value="<?= e($isList ? $o : $k) ?>"><?= e($o) ?></option>
            <?php endforeach; ?>
          </select>
        <?php endforeach; ?>
        <?php if ($cfg['perms']['create']): ?>
          <button class="btn btn-gold ms-auto" id="btnAdd"><i class="bi bi-plus-lg me-1"></i> Add <?= e($c['title']) ?></button>
        <?php endif; ?>
      </div>

      <div class="table-responsive">
        <table class="table table-luxe align-middle" id="crudTable">
          <thead><tr><th>#</th>
            <?php foreach ($c['columns'] as $col): ?><th><?= e($col['label']) ?></th><?php endforeach; ?>
            <th class="text-end">Actions</th></tr></thead>
          <tbody id="crudBody"><tr><td colspan="<?= count($c['columns']) + 2 ?>" class="text-center py-5 text-muted">
            <div class="spinner-border spinner-border-sm me-2"></div>Loading...</td></tr></tbody>
        </table>
      </div>
      <div class="panel-footer d-flex flex-wrap justify-content-between align-items-center gap-2">
        <span class="small text-muted" id="crudInfo"></span>
        <nav aria-label="Pagination"><ul class="pagination pagination-sm mb-0 crud-pager" id="crudPager"></ul></nav>
      </div>
    </div>

    <!-- View modal -->
    <div class="modal fade" id="viewModal" tabindex="-1" aria-hidden="true"><div class="modal-dialog modal-dialog-centered"><div class="modal-content">
      <div class="modal-header"><h5 class="modal-title"><?= e($c['title']) ?> Details</h5><button class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
      <div class="modal-body"><div id="viewAvatar" class="text-center mb-3 d-none"></div><dl class="detail-list mb-0" id="viewBody"></dl></div>
    </div></div></div>

    <!-- Add / Edit modal -->
    <div class="modal fade" id="formModal" tabindex="-1" aria-hidden="true"><div class="modal-dialog modal-dialog-centered modal-lg"><div class="modal-content">
      <form id="crudForm" novalidate enctype="multipart/form-data">
        <input type="hidden" name="id" value="">
        <div class="modal-header"><h5 class="modal-title" id="formModalTitle">Add <?= e($c['title']) ?></h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
        <div class="modal-body"><div class="row g-3"><?php foreach ($c['fields'] as $f) echo crud_field($f); ?></div></div>
        <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn btn-gold">Save</button></div>
      </form>
    </div></div></div>
    <script type="application/json" id="crudConfig"><?= json_encode($cfg, JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) ?></script>
    <?php
}
