<?php
$formatMoney = static fn($value): string => number_format((float) $value, 0, ',', '.') . '₫';
$statusLabels = [
    'pending' => 'Chờ xác nhận', 'confirmed' => 'Đã xác nhận', 'shipping' => 'Đang giao',
    'completed' => 'Hoàn tất', 'cancelled' => 'Đã hủy',
];
$periodLabels = ['day' => '7 ngày gần đây', 'month' => '6 tháng gần đây', 'year' => '5 năm gần đây'];
?>
<span class="eyebrow">HHDM FASHION · QUẢN TRỊ</span>
<h1 class="page-title">Tổng quan</h1>
<p class="page-intro">Theo dõi doanh thu, đơn hàng, sản phẩm và tình hình tồn kho.</p>

<form class="dashboard-filter" method="get" action="index.php">
  <input type="hidden" name="page" value="admin">
  <label>Năm
    <select name="year">
      <option value="">Tất cả năm</option>
      <?php foreach ($availableYears as $yearOption): ?>
        <option value="<?= (int) $yearOption ?>" <?= $filterYear === (int) $yearOption ? 'selected' : '' ?>><?= (int) $yearOption ?></option>
      <?php endforeach; ?>
    </select>
  </label>
  <label>Tháng
    <select name="month">
      <option value="">Tất cả tháng</option>
      <?php for ($monthOption = 1; $monthOption <= 12; $monthOption++): ?>
        <option value="<?= $monthOption ?>" <?= $filterMonth === $monthOption ? 'selected' : '' ?>>Tháng <?= $monthOption ?></option>
      <?php endfor; ?>
    </select>
  </label>
  <button class="button" type="submit">LỌC THỐNG KÊ</button>
  <?php if ($hasDashboardFilter): ?><a class="dashboard-filter-reset" href="index.php?page=admin">Xóa bộ lọc</a><?php endif; ?>
</form>
<?php if ($filterError): ?><p class="dashboard-filter-error" role="alert"><?= $escape($filterError) ?></p><?php endif; ?>

<section class="revenue-overview" aria-labelledby="revenue-title">
  <div class="revenue-overview-copy"><span>DOANH THU CỬA HÀNG · <?= $escape($selectedPeriod) ?></span><h2 id="revenue-title">Tổng doanh thu</h2><p>Chỉ tính các đơn hàng đã hoàn tất trong khoảng thời gian đã chọn.</p></div>
  <div class="revenue-overview-data"><strong class="revenue-total"><?= $formatMoney($stats['completed_revenue']) ?></strong><div class="revenue-metrics"><div><span>Đơn hoàn tất</span><strong><?= number_format((int) $stats['completed_orders']) ?></strong></div></div></div>
</section>

<section class="cards" aria-label="Chỉ số cửa hàng">
  <article class="card"><div class="card-label">TỔNG ĐƠN HÀNG · <?= $escape($selectedPeriod) ?></div><div class="card-value"><?= number_format((int) $stats['total_orders']) ?></div><div class="card-note">Tất cả trạng thái trong kỳ</div></article>
  <article class="card"><div class="card-label">TỔNG SẢN PHẨM</div><div class="card-value"><?= number_format((int) $stats['total_products']) ?></div><div class="card-note"><?= number_format((int) $stats['total_categories']) ?> danh mục</div></article>
  <article class="card"><div class="card-label">KHÁCH HÀNG</div><div class="card-value"><?= number_format((int) $stats['total_customers']) ?></div><div class="card-note">Tài khoản khách hàng</div></article>
</section>

<?php if ($hasDashboardFilter): ?>
  <?php $rows = $dashboard['selected_revenue']; $maxAmount = max(array_map(static fn($row): float => (float) $row['amount'], $rows) ?: [0]); ?>
  <section class="panel"><div class="panel-head"><h2>Doanh thu · <?= $escape($selectedPeriod) ?></h2></div>
    <?php if (!$rows): ?><div class="empty">Không có doanh thu hoàn tất trong khoảng thời gian này.</div>
    <?php else: ?><div class="period-bars">
      <?php foreach ($rows as $row): $width = $maxAmount > 0 ? max(3, (int) round((float) $row['amount'] / $maxAmount * 100)) : 0; $date = (string) $row['period']; $displayDate = $filterYear !== null && $filterMonth !== null ? date('d/m', strtotime($date)) : ($filterYear !== null ? date('m/Y', strtotime($date . '-01')) : $date); ?>
        <div class="period-row"><span><?= $escape($displayDate) ?></span><div class="period-track"><i style="width:<?= $width ?>%"></i></div><strong><?= $formatMoney($row['amount']) ?></strong></div>
      <?php endforeach; ?>
    </div><?php endif; ?>
  </section>
<?php else: ?>
  <section class="panel"><div class="panel-head"><h2>Doanh thu theo thời gian</h2></div>
    <div class="dashboard-periods">
      <?php foreach ($periodLabels as $range => $label): $rows = $dashboard['revenue'][$range]; $maxAmount = max(array_map(static fn($row): float => (float) $row['amount'], $rows) ?: [0]); ?>
        <div class="period-card"><h3><?= $escape($label) ?></h3>
          <?php if (!$rows): ?><div class="empty">Chưa có doanh thu trong khoảng thời gian này.</div>
          <?php else: ?><div class="period-bars">
            <?php foreach ($rows as $row): $width = $maxAmount > 0 ? max(3, (int) round((float) $row['amount'] / $maxAmount * 100)) : 0; $date = (string) $row['period']; $displayDate = $range === 'day' ? date('d/m', strtotime($date)) : ($range === 'month' ? date('m/Y', strtotime($date . '-01')) : $date); ?>
              <div class="period-row"><span><?= $escape($displayDate) ?></span><div class="period-track"><i style="width:<?= $width ?>%"></i></div><strong><?= $formatMoney($row['amount']) ?></strong></div>
            <?php endforeach; ?>
          </div><?php endif; ?>
        </div>
      <?php endforeach; ?>
    </div>
  </section>
<?php endif; ?>

<div class="dashboard-columns">
  <section class="panel"><div class="panel-head"><h2><?= $hasDashboardFilter ? 'Đơn hàng · ' . $escape($selectedPeriod) : 'Đơn hàng mới' ?></h2><a href="index.php?page=admin-orders">QUẢN LÝ ĐƠN HÀNG →</a></div>
    <?php if (!$dashboard['latest_orders']): ?><div class="empty"><?= $hasDashboardFilter ? 'Không có đơn hàng trong khoảng thời gian này.' : 'Chưa có đơn hàng nào.' ?></div><?php else: ?><div class="table-wrap"><table><thead><tr><th>MÃ ĐƠN</th><th>KHÁCH HÀNG</th><th>TRẠNG THÁI</th><th>TỔNG TIỀN</th><th>NGÀY GIỜ ĐẶT</th></tr></thead><tbody>
      <?php foreach ($dashboard['latest_orders'] as $order): ?><tr><td class="person">#<?= (int) $order['order_id'] ?></td><td><?= $escape($order['customer_name'] ?: $order['recipient_name']) ?></td><td><span class="badge badge-customer"><?= $escape($statusLabels[$order['status']] ?? $order['status']) ?></span></td><td class="revenue"><?= $formatMoney($order['total_amount']) ?></td><td class="muted"><?= $escape(date('d/m/Y H:i', strtotime($order['order_date']))) ?></td></tr><?php endforeach; ?>
    </tbody></table></div><?php endif; ?>
    <?php if ($hasDashboardFilter && count($dashboard['latest_orders']) === 50): ?><p class="hint">Đang hiển thị 50 đơn gần nhất trong khoảng thời gian đã chọn.</p><?php endif; ?>
  </section>
  <section class="panel"><div class="panel-head"><h2>Sản phẩm bán chạy</h2><a href="index.php?page=admin-products">XEM SẢN PHẨM →</a></div>
    <?php if (!$dashboard['best_selling_products']): ?><div class="empty">Chưa có dữ liệu bán hàng hoàn tất.</div><?php else: ?><div class="table-wrap"><table><thead><tr><th>SẢN PHẨM</th><th>ĐÃ BÁN</th><th>DOANH THU</th></tr></thead><tbody>
      <?php foreach ($dashboard['best_selling_products'] as $product): ?><tr><td class="person"><?= $escape($product['product_name']) ?></td><td><?= number_format((int) $product['units_sold']) ?></td><td class="revenue"><?= $formatMoney($product['revenue']) ?></td></tr><?php endforeach; ?>
    </tbody></table></div><?php endif; ?>
  </section>
</div>

<section class="panel"><div class="panel-head"><h2>Cảnh báo sắp hết hàng</h2><a href="index.php?page=admin-products">QUẢN LÝ SẢN PHẨM →</a></div>
  <?php if (!$dashboard['low_stock']): ?><div class="empty">Không có size nào còn từ 5 sản phẩm trở xuống.</div><?php else: ?><div class="table-wrap"><table><thead><tr><th>SẢN PHẨM</th><th>KÍCH CỠ</th><th>TỒN KHO</th><th>TÌNH TRẠNG</th></tr></thead><tbody>
    <?php foreach ($dashboard['low_stock'] as $stock): ?><tr><td class="person"><?= $escape($stock['product_name']) ?></td><td><?= $escape($stock['size']) ?></td><td><?= number_format((int) $stock['stock_quantity']) ?></td><td><span class="badge <?= (int) $stock['stock_quantity'] === 0 ? 'badge-admin' : 'badge-customer' ?>"><?= (int) $stock['stock_quantity'] === 0 ? 'Hết hàng' : 'Sắp hết' ?></span></td></tr><?php endforeach; ?>
  </tbody></table></div><?php endif; ?>
</section>

<style>
.cards{grid-template-columns:repeat(3,minmax(0,1fr))}
.dashboard-filter{display:flex;align-items:flex-end;gap:12px;flex-wrap:wrap;margin-top:22px;padding:16px;background:#fff;border:1px solid #e9e9e2;border-radius:5px}.dashboard-filter label{display:grid;gap:6px;color:#686c62;font-size:10px;font-weight:700}.dashboard-filter select{min-width:145px;height:40px;padding:0 10px;border:1px solid #dcddd5;border-radius:3px;background:#fff;color:#2d302a;font:12px 'DM Sans',Arial,sans-serif}.dashboard-filter .button{height:40px}.dashboard-filter-reset{padding:12px 4px;color:#58644b;font-size:11px;text-decoration:none}.dashboard-filter-error{margin:10px 0 0;color:#9a453e;font-size:11px}.period-bars{max-height:430px;overflow:auto}.period-row{grid-template-columns:70px minmax(35px,1fr) auto}@media(max-width:600px){.dashboard-filter{align-items:stretch;flex-direction:column}.dashboard-filter label,.dashboard-filter select,.dashboard-filter .button{width:100%}.dashboard-filter-reset{padding:4px 0}}
.revenue-overview{display:flex;justify-content:space-between;align-items:center;gap:24px;background:#30382b;color:#fff;padding:27px 30px;margin:27px 0 18px;border-radius:5px}.revenue-overview-copy>span{font-size:9px;letter-spacing:.16em;color:#c0c9b5}.revenue-overview h2{font:500 23px 'Playfair Display',Georgia,serif;margin:8px 0}.revenue-overview p{font-size:11px;color:#d0d4ca;margin:0}.revenue-overview-data{text-align:right}.revenue-total{font:500 33px 'Playfair Display',Georgia,serif}.revenue-metrics{display:flex;justify-content:flex-end;gap:24px;margin-top:12px}.revenue-metrics div{display:grid;gap:4px}.revenue-metrics span{font-size:9px;color:#c0c9b5}.revenue-metrics strong{font-size:11px}.dashboard-periods{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:18px}.period-card{min-width:0;padding:16px;background:#fafaf8;border:1px solid #efefe9}.period-card h3{font:600 12px 'DM Sans',Arial,sans-serif;margin:0 0 14px}.period-bars{display:grid;gap:10px}.period-row{display:grid;grid-template-columns:48px minmax(35px,1fr) auto;align-items:center;gap:8px;font-size:9px}.period-row>span{color:#777b71}.period-row strong{font-size:9px;font-weight:600;white-space:nowrap}.period-track{height:6px;border-radius:5px;background:#e9ebe5;overflow:hidden}.period-track i{display:block;height:100%;background:#778569;border-radius:5px}.dashboard-columns{display:grid;grid-template-columns:minmax(0,1.2fr) minmax(0,.8fr);gap:20px}.dashboard-columns .panel{min-width:0}@media(max-width:1050px){.dashboard-periods{grid-template-columns:1fr}.dashboard-columns{grid-template-columns:1fr}}@media(max-width:700px){.cards{grid-template-columns:repeat(2,minmax(0,1fr))}}@media(max-width:600px){.cards{grid-template-columns:1fr}.revenue-overview{align-items:flex-start;flex-direction:column;padding:22px}.revenue-overview-data{text-align:left}.revenue-metrics{justify-content:flex-start}.period-row{grid-template-columns:42px minmax(25px,1fr) auto}.period-row strong{font-size:8px}}
.revenue-overview h2,.revenue-overview .revenue-total{color:#fff}
</style>
