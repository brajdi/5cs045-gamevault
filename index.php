<?php
// Home page, lists all games with search, filters and sort
require __DIR__ . '/includes/init.php';

/* SEARCH FILTERS */
// Read the search form values from the URL
$filters = [
    'q'          => trim((string) filter_input(INPUT_GET, 'q')),
    'genre'      => (string) filter_input(INPUT_GET, 'genre'),
    'platform'   => (string) filter_input(INPUT_GET, 'platform'),
    'year_from'  => filter_input(INPUT_GET, 'year_from', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1970, 'max_range' => 2100]]),
    'year_to'    => filter_input(INPUT_GET, 'year_to', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1970, 'max_range' => 2100]]),
    'max_price'  => filter_input(INPUT_GET, 'max_price', FILTER_VALIDATE_FLOAT, ['options' => ['min_range' => 0]]),
    'min_rating' => filter_input(INPUT_GET, 'min_rating', FILTER_VALIDATE_FLOAT, ['options' => ['min_range' => 0, 'max_range' => 10]]),
    'sort'       => (string) filter_input(INPUT_GET, 'sort'),
];

// Build the WHERE part only from the filters that were filled in
$where = [];
$params = [];
if ($filters['q'] !== '') {
    $where[] = '(game_name LIKE ? OR developer LIKE ?)';
    $like = '%' . mb_substr($filters['q'], 0, 100) . '%';
    array_push($params, $like, $like);
}
if (in_array($filters['genre'], GENRES, true)) {
    $where[] = 'genre = ?';
    $params[] = $filters['genre'];
}
if (in_array($filters['platform'], PLATFORMS, true)) {
    $where[] = 'platform = ?';
    $params[] = $filters['platform'];
}
if (is_int($filters['year_from'])) {
    $where[] = 'YEAR(released_date) >= ?';
    $params[] = $filters['year_from'];
}
if (is_int($filters['year_to'])) {
    $where[] = 'YEAR(released_date) <= ?';
    $params[] = $filters['year_to'];
}
if (is_float($filters['max_price'])) {
    $where[] = 'price <= ?';
    $params[] = $filters['max_price'];
}
if (is_float($filters['min_rating'])) {
    $where[] = 'rating >= ?';
    $params[] = $filters['min_rating'];
}

/* SORTING */
$sorts = [
    'newest' => 'released_date DESC',
    'oldest' => 'released_date ASC',
    'rating' => 'rating DESC, game_name',
    'price'  => 'price ASC, game_name',
    'name'   => 'game_name ASC',
];
$order = $sorts[$filters['sort']] ?? $sorts['newest'];

/* RUN THE SEARCH */
// Run the search with a prepared statement
$sql = 'SELECT game_id, game_name, released_date, rating, genre, platform, price, developer, cover_image FROM videogames'
     . ($where ? ' WHERE ' . implode(' AND ', $where) : '')
     . ' ORDER BY ' . $order;
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$games = $stmt->fetchAll();

/* TRAILER BANNER */
// Top 5 rated games with a trailer for the banner, each name once, only when not searching
$featured = [];
if (!$where) {
    $rows = $pdo->query('SELECT game_id, game_name, trailer_id FROM videogames WHERE trailer_id IS NOT NULL ORDER BY rating DESC, game_name LIMIT 20');
    foreach ($rows as $row) {
        $featured[$row['game_name']] ??= $row;
    }
    $featured = array_slice(array_values($featured), 0, 5);
}

/* SHOW THE PAGE */
render('index.html.twig', [
    'featured'  => $featured,
    'games'     => $games,
    'filters'   => $filters,
    'searching' => $where !== [],
]);
