<!--
MIT License

Copyright (c) 2026 Ștefan-Mihai MOGA

Permission is hereby granted, free of charge, to any person obtaining a copy
of this software and associated documentation files (the "Software"), to deal
in the Software without restriction, including without limitation the rights
to use, copy, modify, merge, publish, distribute, sublicense, and/or sell
copies of the Software, and to permit persons to whom the Software is
furnished to do so, subject to the following conditions:

The above copyright notice and this permission notice shall be included in all
copies or substantial portions of the Software.

THE SOFTWARE IS PROVIDED "AS IS", WITHOUT WARRANTY OF ANY KIND, EXPRESS OR
IMPLIED, INCLUDING BUT NOT LIMITED TO THE WARRANTIES OF MERCHANTABILITY,
FITNESS FOR A PARTICULAR PURPOSE AND NONINFRINGEMENT. IN NO EVENT SHALL THE
AUTHORS OR COPYRIGHT HOLDERS BE LIABLE FOR ANY CLAIM, DAMAGES OR OTHER
LIABILITY, WHETHER IN AN ACTION OF CONTRACT, TORT OR OTHERWISE, ARISING FROM,
OUT OF OR IN CONNECTION WITH THE SOFTWARE OR THE USE OR OTHER DEALINGS IN THE
SOFTWARE.
-->

<?php
/**
 * Displays daily BNR rates grouped by month, with monthly minima and maxima.
 */
require __DIR__ . '/CursValutarAnual.php';

/**
 * Escapes a string for safe insertion into HTML.
 */
function h(string $s): string
{
	return htmlspecialchars($s, ENT_QUOTES, 'UTF-8');
}

$error = null;
$anual = null;
$monthlyRates = [];
$monthlyExtremes = [];
$year = '';
$currencies = ['EUR', 'USD', 'GBP'];

try {
	$anual = new CursValutarAnual();
	$year = substr($anual->getDate(), 0, 4);

	foreach ($anual->getDates() as $date) {
		$month = substr($date, 0, 7);
		foreach ($currencies as $currency) {
			$rate = $anual->hasCurrency($date, $currency) ? $anual->getRate($date, $currency) : null;
			$monthlyRates[$month][$date][$currency] = $rate;
			if ($rate === null) {
				continue;
			}

			$monthlyExtremes[$month][$currency]['min'] =
				min($monthlyExtremes[$month][$currency]['min'] ?? $rate, $rate);
			$monthlyExtremes[$month][$currency]['max'] =
				max($monthlyExtremes[$month][$currency]['max'] ?? $rate, $rate);
		}
	}

	if (!$monthlyExtremes) {
		throw new RuntimeException('No EUR, USD or GBP rates found in BNR annual feed.');
	}
} catch (RuntimeException $e) {
	http_response_code(503);
	$error = 'Cursul valutar nu este disponibil momentan. Va rugam reveniti.';
}

$months = [
	'01' => 'Ianuarie',
	'02' => 'Februarie',
	'03' => 'Martie',
	'04' => 'Aprilie',
	'05' => 'Mai',
	'06' => 'Iunie',
	'07' => 'Iulie',
	'08' => 'August',
	'09' => 'Septembrie',
	'10' => 'Octombrie',
	'11' => 'Noiembrie',
	'12' => 'Decembrie',
];
?>
<!DOCTYPE html>
<html lang="ro">
	<head>
		<meta charset="utf-8">
		<title>Cursuri zilnice EUR, USD și GBP (BNR)</title>
		<link rel="icon" type="image/png" href="romania-flag-square-icon-256.png">
		<link rel="apple-touch-icon" href="romania-flag-square-icon-256.png">
		<meta name="viewport" content="width=device-width, initial-scale=1">
		<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.9/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-yEPZ7jP9S0QKiUQ0m3jjsO4ProIW7wvR9gXkI7JOGa2XVsw53Yke2bsdkBbjmmiX" crossorigin="anonymous">
		<style type="text/css">
			body { display: flex; flex-direction: column; min-height: 100vh; }
			header, footer { background: black; color: white; padding: 1rem; text-align: center; position: sticky; z-index: 1000; }
			header { top: 0; }
			footer { bottom: 0; }
			main { flex: 1; padding: 1rem; }
		</style>
	</head>
	<body>
		<header>
			<strong>Cursuri zilnice EUR, USD și GBP (Banca Națională a României)</strong>
		</header>
		<main class="container">
			<?php if ($error !== null): ?>
				<div class="alert alert-danger text-center"><?= h($error) ?></div>
			<?php else: ?>
				<p class="text-center">
					Cursurile zilnice EUR, USD și GBP pentru anul <strong><?= h($year) ?></strong>,
					grupate pe luni, cu valorile minime și maxime publicate de BNR.
					Valorile sunt exprimate în <?= h($anual->getOrigCurrency()) ?> pentru o unitate de valută.
					Sunt afișate doar zilele publicate de BNR; o liniuță indică un curs indisponibil.
				</p>
				<?php foreach ($monthlyRates as $month => $dailyRates): ?>
					<div class="table-responsive">
						<table class="table table-striped table-hover w-auto mx-auto">
							<caption class="caption-top text-center fw-bold"><?= h($months[substr($month, 5, 2)] . ' ' . substr($month, 0, 4)) ?></caption>
							<thead>
								<tr>
									<th scope="col">Data</th>
									<?php foreach ($currencies as $currency): ?>
										<th scope="col" class="text-end"><?= h($currency) ?></th>
									<?php endforeach; ?>
								</tr>
							</thead>
							<tbody>
								<?php foreach ($dailyRates as $date => $rates): ?>
									<tr>
										<th scope="row"><?= h($date) ?></th>
										<?php foreach ($currencies as $currency): ?>
											<td class="text-end"><?= $rates[$currency] !== null ? number_format($rates[$currency], 4, ',', '.') : '—' ?></td>
										<?php endforeach; ?>
									</tr>
								<?php endforeach; ?>
							</tbody>
							<tfoot>
								<?php foreach (['min' => 'Minim', 'max' => 'Maxim'] as $extreme => $label): ?>
									<tr>
										<th scope="row"><?= h($label) ?></th>
										<?php foreach ($currencies as $currency): ?>
											<?php $value = $monthlyExtremes[$month][$currency][$extreme] ?? null; ?>
											<td class="text-end fw-bold"><?= $value !== null ? number_format($value, 4, ',', '.') : '—' ?></td>
										<?php endforeach; ?>
									</tr>
								<?php endforeach; ?>
							</tfoot>
						</table>
					</div>
				<?php endforeach; ?>
				<p class="text-center text-muted small">Sursa: <?= h($anual->getPublisher()) ?></p>
			<?php endif; ?>
			<p class="text-center"><a href="/">Acasă</a> | <a href="CursulMediuValutar.php">Cursuri medii lunare EUR, USD și GBP</a> | <a href="EvolutieValutaEUR.php">Evoluție EUR/RON</a> | <a href="EvolutieValutaUSD.php">Evoluție USD/RON</a> | <a href="EvolutieValutaGBP.php">Evoluție GBP/RON</a></p>
		</main>
		<footer>
			Website dezvoltat de <a href="https://www.moga.doctor/" target="_blank">Stefan-Mihai MOGA</a>
		</footer>
		<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.9/dist/js/bootstrap.bundle.min.js" integrity="sha384-WyOxWvTyr1QaMPfiPJSv76iReVthorl5uWlFtZPyK0IEB0hGzo9y5Bp9mYanr8Bu" crossorigin="anonymous"></script>
	</body>
</html>
