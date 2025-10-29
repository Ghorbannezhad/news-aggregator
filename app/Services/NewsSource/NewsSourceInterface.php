<?php

namespace App\Services\NewsSource;


interface NewsSourceInterface
{
    /**
     * Fetch news from the source
     *
     * @return int
     */
    public function fetchNews(int $pageSize = 50): int;

}

