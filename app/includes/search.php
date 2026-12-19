<?php

/**
 * Mengambil keyword & field filter pencarian dari query string secara aman (whitelist),
 * lalu menyusun klausa WHERE dan binding bernama (aman untuk ATTR_EMULATE_PREPARES => false).
 */
function getSearchFilter(array $fields, $keywordParam = 'search', $fieldParam = 'field', $defaultField = 'all')
{
    $rawKeyword = $_GET[$keywordParam] ?? '';
    $keyword = is_string($rawKeyword) ? trim($rawKeyword) : '';

    $rawField = $_GET[$fieldParam] ?? '';
    $requestedField = is_string($rawField) ? trim($rawField) : '';

    if (!array_key_exists($requestedField, $fields)) {
        $field = array_key_exists($defaultField, $fields)
            ? $defaultField
            : (string) array_key_first($fields);
    } else {
        $field = $requestedField;
    }

    $whereSql = '';
    $bindings = [];

    if ($keyword !== '') {
        $columns = $fields[$field]['columns'] ?? [];
        $likeValue = '%' . $keyword . '%';
        $conditions = [];

        foreach (array_values($columns) as $index => $column) {
            $placeholder = ':search_' . $index;
            $conditions[] = $column . ' LIKE ' . $placeholder;
            $bindings[$placeholder] = $likeValue;
        }

        if (count($conditions) > 0) {
            $whereSql = 'WHERE ' . implode(' OR ', $conditions);
        }
    }

    return [
        'keyword' => $keyword,
        'keywordParam' => $keywordParam,
        'field' => $field,
        'fieldParam' => $fieldParam,
        'defaultField' => $defaultField,
        'fieldLabel' => $fields[$field]['label'] ?? '',
        'fields' => $fields,
        'whereSql' => $whereSql,
        'bindings' => $bindings,
    ];
}

/**
 * Mengambil parameter pencarian & filter aktif untuk diteruskan ke renderPagination().
 */
function getSearchParams(array $filter)
{
    $params = [];

    if ($filter['keyword'] !== '') {
        $params[$filter['keywordParam']] = $filter['keyword'];
    }

    if ($filter['field'] !== $filter['defaultField']) {
        $params[$filter['fieldParam']] = $filter['field'];
    }

    return $params;
}

/**
 * Menampilkan form pencarian dengan dropdown filter kolom dan ikon ⌕ / × (tanpa tombol Reset).
 */
function renderSearchForm($actionUrl, array $filter, array $options = [])
{
    $placeholder = $options['placeholder'] ?? 'Cari data...';
    $inputId = $options['inputId'] ?? '';
    $limit = $options['limit'] ?? null;
    $defaultLimit = $options['defaultLimit'] ?? 10;

    $liveSearch = !empty($options['liveSearch']);
    $liveUrl = $options['liveUrl'] ?? $actionUrl;
    $targetBody = $options['targetBody'] ?? '';
    $targetPagination = $options['targetPagination'] ?? '';
    $targetTotal = $options['targetTotal'] ?? '';
    $targetLoading = $options['targetLoading'] ?? '';

    $hasCustomLimit = $limit !== null && (int) $limit !== (int) $defaultLimit;
    $hasValue = $filter['keyword'] !== '';

    $esc = static function ($value) {
        return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
    };
?>
    <form
        action="<?= $esc($actionUrl) ?>"
        method="GET"
        class="search-filter-form"
        <?php if ($liveSearch): ?>
        data-live-search
        data-live-url="<?= $esc($liveUrl) ?>"
        data-keyword-param="<?= $esc($filter['keywordParam']) ?>"
        data-field-param="<?= $esc($filter['fieldParam']) ?>"
        data-default-field="<?= $esc($filter['defaultField']) ?>"
        data-default-limit="<?= (int) $defaultLimit ?>"
        <?php if ($targetBody !== ''): ?>data-target-body="<?= $esc($targetBody) ?>" <?php endif; ?>
        <?php if ($targetPagination !== ''): ?>data-target-pagination="<?= $esc($targetPagination) ?>" <?php endif; ?>
        <?php if ($targetTotal !== ''): ?>data-target-total="<?= $esc($targetTotal) ?>" <?php endif; ?>
        <?php if ($targetLoading !== ''): ?>data-target-loading="<?= $esc($targetLoading) ?>" <?php endif; ?>
        <?php endif; ?>>

        <?php if ($hasCustomLimit): ?>
            <input type="hidden" name="limit" value="<?= (int) $limit ?>">
        <?php endif; ?>

        <select
            name="<?= $esc($filter['fieldParam']) ?>"
            class="search-field-select"
            aria-label="Filter kolom pencarian">
            <?php foreach ($filter['fields'] as $key => $meta): ?>
                <option
                    value="<?= $esc($key) ?>"
                    <?= $filter['field'] === $key ? 'selected' : '' ?>>
                    <?= $esc($meta['label']) ?>
                </option>
            <?php endforeach; ?>
        </select>

        <div class="search-box<?= $hasValue ? ' has-value' : '' ?>">
            <input
                type="text"
                <?php if ($inputId !== ''): ?>id="<?= $esc($inputId) ?>" <?php endif; ?>
                name="<?= $esc($filter['keywordParam']) ?>"
                placeholder="<?= $esc($placeholder) ?>"
                value="<?= $esc($filter['keyword']) ?>"
                autocomplete="off">
            <span class="search-icon-lens" aria-hidden="true">⌕</span>
            <button
                type="button"
                class="search-clear-btn"
                aria-label="Hapus pencarian"
                title="Hapus pencarian">×</button>
        </div>

    </form>
<?php
}
