<?php

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

require_login();

$pdo = db();

$selectedDomain = $_GET['domain'] ?? '';
$domainFilter = $selectedDomain ? 'AND domain = :domain' : '';

$since = (new DateTimeImmutable('-29 days'))->format('Y-m-d');

$totalsStmt = $pdo->prepare(
  "SELECT SUM(views) AS views, SUM(uniques) AS uniques
   FROM pageviews
   WHERE day >= :since $domainFilter"
);
$params = [':since' => $since];
if ($selectedDomain) {
  $params[':domain'] = $selectedDomain;
}
$totalsStmt->execute($params);
$totals = $totalsStmt->fetch() ?: ['views' => 0, 'uniques' => 0];

$seriesStmt = $pdo->prepare(
  "SELECT day, SUM(views) AS views, SUM(uniques) AS uniques
   FROM pageviews
   WHERE day >= :since $domainFilter
   GROUP BY day
   ORDER BY day ASC"
);
$seriesStmt->execute($params);
$series = $seriesStmt->fetchAll();

$topStmt = $pdo->prepare(
  "SELECT domain, path, SUM(views) AS views
   FROM pageviews
   WHERE day >= :since $domainFilter
   GROUP BY domain, path
   ORDER BY views DESC
   LIMIT 8"
);
$topStmt->execute($params);
$topPages = $topStmt->fetchAll();

$domains = $pdo->query('SELECT DISTINCT domain FROM pageviews ORDER BY domain ASC')->fetchAll();

$chartLabels = [];
$chartViews = [];
$chartUniques = [];
foreach ($series as $row) {
  $chartLabels[] = $row['day'];
  $chartViews[] = (int) $row['views'];
  $chartUniques[] = (int) $row['uniques'];
}
?>
<!doctype html>
<html lang="en">
  <head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Phalarthao Dashboard</title>
    <link
      href="https://fonts.googleapis.com/css2?family=Sora:wght@400;600;700&family=Source+Sans+3:wght@300;400;500;600&display=swap"
      rel="stylesheet"
    />
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
    <link rel="stylesheet" href="admin.css" />
  </head>
  <body class="dashboard">
    <header class="dash-header">
      <div>
        <h1>Analytics Dashboard</h1>
        <p>Last 30 days of activity.</p>
      </div>
      <div class="header-actions">
        <form method="get" class="domain-filter">
          <label>
            Site
            <select name="domain" onchange="this.form.submit()">
              <option value="">All domains</option>
              <?php foreach ($domains as $domain): ?>
                <option value="<?php echo htmlspecialchars($domain['domain'], ENT_QUOTES, 'UTF-8'); ?>" <?php echo $selectedDomain === $domain['domain'] ? 'selected' : ''; ?>>
                  <?php echo htmlspecialchars($domain['domain'], ENT_QUOTES, 'UTF-8'); ?>
                </option>
              <?php endforeach; ?>
            </select>
          </label>
        </form>
        <a class="btn" href="logout.php">Log out</a>
      </div>
    </header>

    <section class="stats-grid">
      <article>
        <h2>Total Views</h2>
        <p><?php echo number_format((int) $totals['views']); ?></p>
      </article>
      <article>
        <h2>Unique Visitors</h2>
        <p><?php echo number_format((int) $totals['uniques']); ?></p>
      </article>
    </section>

    <section class="chart-card">
      <canvas id="trafficChart" height="120"></canvas>
    </section>

    <section class="table-card">
      <h2>Top Pages</h2>
      <?php if (!$topPages): ?>
        <p>No data yet.</p>
      <?php else: ?>
        <table>
          <thead>
            <tr>
              <th>Domain</th>
              <th>Path</th>
              <th>Views</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($topPages as $row): ?>
              <tr>
                <td><?php echo htmlspecialchars($row['domain'], ENT_QUOTES, 'UTF-8'); ?></td>
                <td><?php echo htmlspecialchars($row['path'], ENT_QUOTES, 'UTF-8'); ?></td>
                <td><?php echo number_format((int) $row['views']); ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      <?php endif; ?>
    </section>

    <script>
      const labels = <?php echo json_encode($chartLabels); ?>;
      const views = <?php echo json_encode($chartViews); ?>;
      const uniques = <?php echo json_encode($chartUniques); ?>;

      const ctx = document.getElementById('trafficChart');
      if (ctx) {
        new Chart(ctx, {
          type: 'line',
          data: {
            labels,
            datasets: [
              {
                label: 'Views',
                data: views,
                borderColor: '#0c6b6b',
                backgroundColor: 'rgba(12, 107, 107, 0.2)',
                fill: true,
                tension: 0.35
              },
              {
                label: 'Unique',
                data: uniques,
                borderColor: '#7fd6c6',
                backgroundColor: 'rgba(127, 214, 198, 0.15)',
                fill: true,
                tension: 0.35
              }
            ]
          },
          options: {
            responsive: true,
            plugins: {
              legend: {
                position: 'bottom'
              }
            },
            scales: {
              y: {
                beginAtZero: true
              }
            }
          }
        });
      }
    </script>
  </body>
</html>
