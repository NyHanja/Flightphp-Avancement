<?php


class ListQuery
{
    public string $search = '';
    public string $sort;
    public string $dir = 'asc';
    public int $page = 1;
    public int $perPage;

    private array $sortColumns;
    private array $filters = [];

    /**
     * @param array 
     * @param string 
     * @param array  
     * @param int    
     */
    public function __construct(array $sortColumns, string $defaultSort, array $filterNames = [], int $perPage = 10)
    {
        $get = Flight::request()->query->getData();

        $this->sortColumns = $sortColumns;
        $this->perPage     = $perPage;
        $this->search      = trim((string)($get['q'] ?? ''));

        $sort       = (string)($get['sort'] ?? '');
        $this->sort = array_key_exists($sort, $sortColumns) ? $sort : $defaultSort;
        $this->dir  = (($get['dir'] ?? '') === 'desc') ? 'desc' : 'asc';

        $this->page = max(1, (int)($get['page'] ?? 1));

        foreach ($filterNames as $name) {
            $value = trim((string)($get[$name] ?? ''));
            if ($value !== '') {
                $this->filters[$name] = $value;
            }
        }
    }

    public function filter(string $name): ?string
    {
        return $this->filters[$name] ?? null;
    }

    public function isFiltered(): bool
    {
        return $this->search !== '' || $this->filters !== [];
    }

    public function orderBy(): string
    {
        return $this->sortColumns[$this->sort] . ' ' . strtoupper($this->dir);
    }

    public function limit(): int
    {
        return $this->perPage;
    }

    public function offset(): int
    {
        return ($this->page - 1) * $this->perPage;
    }

    public function url(array $changes = []): string
    {
        $params = array_merge([
            'q'    => $this->search,
            'sort' => $this->sort,
            'dir'  => $this->dir,
            'page' => $this->page > 1 ? $this->page : null,
        ], $this->filters, $changes);

        $params = array_filter($params, fn($v) => $v !== null && $v !== '');
        $path   = strtok(Flight::request()->url, '?');

        return $path . ($params ? '?' . http_build_query($params) : '');
    }

    public function sortLink(string $key, string $label): string
    {
        $active = $this->sort === $key;
        $dir    = ($active && $this->dir === 'asc') ? 'desc' : 'asc';
        $arrow  = $active ? ($this->dir === 'asc' ? ' ▲' : ' ▼') : '';

        return '<a class="text-decoration-none" href="' . e($this->url(['sort' => $key, 'dir' => $dir, 'page' => null])) . '">'
            . e($label) . $arrow . '</a>';
    }

    public function hiddenSortFields(): string
    {
        return '<input type="hidden" name="sort" value="' . e($this->sort) . '">'
            . '<input type="hidden" name="dir" value="' . e($this->dir) . '">';
    }

    public function pagination(int $total): string
    {
        $pages = max(1, (int)ceil($total / $this->perPage));
        if ($pages === 1) {
            return '';
        }

        $html = '<nav aria-label="Pagination"><ul class="pagination justify-content-center">';
        for ($i = 1; $i <= $pages; $i++) {
            $active = $i === $this->page ? ' active" aria-current="page' : '';
            $html  .= '<li class="page-item' . $active . '"><a class="page-link" href="'
                . e($this->url(['page' => $i])) . '">' . $i . '</a></li>';
        }
        return $html . '</ul></nav>';
    }
}