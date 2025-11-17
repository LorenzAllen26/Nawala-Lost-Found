<?php
// auto_match.php
function find_matches($pdo, $new_item, $limit = 3) {
    $type_opposite = $new_item['type'] === 'lost' ? 'found' : 'lost';
    $keywords = extract_keywords($new_item['description']);
    $score_sql = "0";

    // Build dynamic score
    $score_sql .= " + IF(l.category = ?, 30, 0)";
    $score_sql .= " + IF(l.route = ? OR l.route IS NULL AND ? IS NULL, 20, 0)";
    $score_sql .= " + IF(l.location = ? OR l.location IS NULL AND ? IS NULL, 15, 0)";
    $score_sql .= " + (";
    foreach ($keywords as $i => $kw) {
        $score_sql .= ($i > 0 ? " + " : "") . "IF(LOWER(l.description) LIKE LOWER(?), 10, 0)";
    }
    $score_sql .= ")";
    $score_sql .= " + IF(ABS(TIMESTAMPDIFF(HOUR, l.reported_at, NOW())) <= 24, 15, 0)";

    $params = [
        $new_item['category'],
        $new_item['route'], $new_item['route'],
        $new_item['location'], $new_item['location']
    ];
    foreach ($keywords as $kw) {
        $params[] = "%$kw%";
    }

    $sql = "
        SELECT l.*, 
               ($score_sql) AS match_score
        FROM items l
        WHERE l.type = ? 
          AND l.status = 'pending'
          AND l.id != ?
        HAVING match_score > 30
        ORDER BY match_score DESC
        LIMIT ?
    ";

    $params = array_merge($params, [$type_opposite, $new_item['id'], $limit]);

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

function extract_keywords($text, $limit = 5) {
    $stopwords = ['the', 'a', 'an', 'and', 'or', 'but', 'in', 'on', 'at', 'to', 'for', 'of', 'with', 'is', 'was', 'i', 'it', 'you', 'he', 'she', 'we', 'they'];
    $words = preg_split('/\W+/', strtolower($text), -1, PREG_SPLIT_NO_EMPTY);
    $words = array_diff($words, $stopwords);
    $words = array_filter($words, fn($w) => strlen($w) > 2);
    $freq = array_count_values($words);
    arsort($freq);
    return array_slice(array_keys($freq), 0, $limit);
}
?>