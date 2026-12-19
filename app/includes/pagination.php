<?php

/**
 * Menghitung state pagination dari query string (?page=&limit=).
 */
function getPagination($totalItems, $defaultLimit = 10, array $allowedLimits = [5, 10, 20, 50, 100])
{
    $totalItems = max(0, (int) $totalItems);

    $limitInput = filter_input(INPUT_GET, 'limit', FILTER_VALIDATE_INT);
    $limit = in_array($limitInput, $allowedLimits, true) ? $limitInput : (int) $defaultLimit;

    $page = filter_input(INPUT_GET, 'page', FILTER_VALIDATE_INT);
    if (!$page || $page < 1) {
        $page = 1;
    }

    $totalPages = max(1, (int) ceil($totalItems / $limit));
    if ($page > $totalPages) {
        $page = $totalPages;
    }

    $offset = ($page - 1) * $limit;

    return [
        'total' => $totalItems,
        'limit' => $limit,
        'defaultLimit' => (int) $defaultLimit,
        'allowedLimits' => $allowedLimits,
        'page' => $page,
        'totalPages' => $totalPages,
        'offset' => $offset,
        'startItem' => $totalItems > 0 ? $offset + 1 : 0,
        'endItem' => $totalItems > 0 ? min($offset + $limit, $totalItems) : 0,
    ];
}

/**
 * Membangun URL pagination dengan tetap mempertahankan parameter pencarian & limit.
 */
function buildPaginationUrl($baseUrl, $pageNumber, array $pagination, array $extraParams = [])
{
    $filtered = array_filter($extraParams, static function ($value) {
        return $value !== '' && $value !== null;
    });

    $params = array_merge($filtered, [
        'page' => (int) $pageNumber,
    ]);

    if ($pagination['limit'] !== $pagination['defaultLimit']) {
        $params['limit'] = $pagination['limit'];
    }

    return $baseUrl . '?' . http_build_query($params);
}

/**
 * Menampilkan bar pagination (opsi limit, info data, dan tombol halaman).
 */
function renderPagination($baseUrl, array $pagination, array $options = [])
{
    if ($pagination['total'] <= 0) {
        return;
    }

    $itemLabel = $options['itemLabel'] ?? 'data';
    $selectId = $options['selectId'] ?? 'limitSelect';
    $extraParams = $options['params'] ?? [];
    $window = (int) ($options['window'] ?? 1);

    $page = $pagination['page'];
    $totalPages = $pagination['totalPages'];
    $startPage = max(1, $page - $window);
    $endPage = min($totalPages, $page + $window);

    $esc = static function ($value) {
        return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
    };
?>
    <div class="pagination-bar">

        <div class="pagination-meta">

            <form
                action="<?= $esc($baseUrl) ?>"
                method="GET"
                class="per-page-form">

                <?php foreach ($extraParams as $key => $value): ?>
                    <?php if ($value !== '' && $value !== null): ?>
                        <input type="hidden" name="<?= $esc($key) ?>" value="<?= $esc($value) ?>">
                    <?php endif; ?>
                <?php endforeach; ?>

                <input type="hidden" name="page" value="1">

                <label for="<?= $esc($selectId) ?>">Tampilkan</label>
                <select
                    id="<?= $esc($selectId) ?>"
                    name="limit"
                    onchange="this.form.submit()">
                    <?php foreach ($pagination['allowedLimits'] as $option): ?>
                        <option
                            value="<?= (int) $option ?>"
                            <?= $pagination['limit'] === (int) $option ? 'selected' : '' ?>>
                            <?= (int) $option ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <span>data</span>

            </form>

            <p class="pagination-info">
                Menampilkan <strong><?= number_format($pagination['startItem']) ?>–<?= number_format($pagination['endItem']) ?></strong>
                dari <strong><?= number_format($pagination['total']) ?></strong> <?= $esc($itemLabel) ?>
            </p>

        </div>

        <?php if ($totalPages > 1): ?>

            <nav class="pagination-links" aria-label="Navigasi halaman">

                <?php if ($page > 1): ?>
                    <a href="<?= $esc(buildPaginationUrl($baseUrl, $page - 1, $pagination, $extraParams)) ?>" class="pagination-btn">
                        ← Sebelumnya
                    </a>
                <?php else: ?>
                    <span class="pagination-btn is-disabled" aria-disabled="true">
                        ← Sebelumnya
                    </span>
                <?php endif; ?>

                <?php if ($startPage > 1): ?>
                    <a href="<?= $esc(buildPaginationUrl($baseUrl, 1, $pagination, $extraParams)) ?>" class="pagination-btn">1</a>
                    <?php if ($startPage > 2): ?>
                        <span class="pagination-ellipsis">…</span>
                    <?php endif; ?>
                <?php endif; ?>

                <?php for ($i = $startPage; $i <= $endPage; $i++): ?>
                    <a
                        href="<?= $esc(buildPaginationUrl($baseUrl, $i, $pagination, $extraParams)) ?>"
                        class="pagination-btn <?= $i === $page ? 'is-active' : '' ?>"
                        <?= $i === $page ? 'aria-current="page"' : '' ?>>
                        <?= $i ?>
                    </a>
                <?php endfor; ?>

                <?php if ($endPage < $totalPages): ?>
                    <?php if ($endPage < $totalPages - 1): ?>
                        <span class="pagination-ellipsis">…</span>
                    <?php endif; ?>
                    <a href="<?= $esc(buildPaginationUrl($baseUrl, $totalPages, $pagination, $extraParams)) ?>" class="pagination-btn">
                        <?= $totalPages ?>
                    </a>
                <?php endif; ?>

                <?php if ($page < $totalPages): ?>
                    <a href="<?= $esc(buildPaginationUrl($baseUrl, $page + 1, $pagination, $extraParams)) ?>" class="pagination-btn">
                        Berikutnya →
                    </a>
                <?php else: ?>
                    <span class="pagination-btn is-disabled" aria-disabled="true">
                        Berikutnya →
                    </span>
                <?php endif; ?>

            </nav>

        <?php endif; ?>

    </div>
<?php
}
