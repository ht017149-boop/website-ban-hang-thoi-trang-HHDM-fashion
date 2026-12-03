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

<section class="revenue-overview" aria-labelledby="revenue-title">
  <div class="revenue-overview-copy"><span>DOANH THU CỬA HÀNG</span><h2 id="revenue-title">Tổng doanh thu</h2><p>Tính từ các đơn hàng đã hoàn tất.</p></div>
  <div class="revenue-overview-data"><strong class="revenue-total"><?= $formatMoney($stats['completed_revenue']) ?></strong><div class="revenue-metrics"><div><span>Tháng này</span><strong><?= $formatMoney($stats['monthly_revenue']) ?></strong></div><div><span>Đơn hoàn tất</span><strong><?= number_format((int) $stats['completed_orders']) ?></strong></div></div></div>
</section>

<section class="cards" aria-label="Chỉ số cửa hàng">
  <article class="card"><div class="card-label">TỔNG ĐƠN HÀNG</div><div class="card-value"><?= number_format((int) $stats['total_orders']) ?></div><div class="card-note">Tất cả trạng thái</div></article>
  <article class="card"><div class="card-label">TỔNG SẢN PHẨM</div><div class="card-value"><?= number_format((int) $stats['total_products']) ?></div><div class="card-note"><?= number_format((int) $stats['total_categories']) ?> danh mục</div></article>
  <article class="card"><div class="card-label">KHÁCH HÀNG</div><div class="card-value"><?= number_format((int) $stats['total_customers']) ?></div><div class="card-note">Tài khoản khách hàng</div></article>
  <article class="card"><div class="card-label">ĐƠN HOÀN TẤT</div><div class="card-value"><?= number_format((int) $stats['completed_orders']) ?></div><div class="card-note">Đã ghi nhận doanh thu</div></article>
</section>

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

<div class="dashboard-columns">
  <section class="panel"><div class="panel-head"><h2>Đơn hàng mới</h2><a href="index.php?page=admin-orders">QUẢN LÝ ĐƠN HÀNG →</a></div>
    <?php if (!$dashboard['latest_orders']): ?><div class="empty">Chưa có đơn hàng nào.</div><?php else: ?><div class="table-wrap"><table><thead><tr><th>MÃ ĐƠN</th><th>KHÁCH HÀNG</th><th>TRẠNG THÁI</th><th>TỔNG TIỀN</th><th>NGÀY ĐẶT</th></tr></thead><tbody>
      <?php foreach ($dashboard['latest_orders'] as $order): ?><tr><td class="person">#<?= (int) $order['order_id'] ?></td><td><?= $escape($order['customer_name'] ?: $order['recipient_name']) ?></td><td><span class="badge badge-customer"><?= $escape($statusLabels[$order['status']] ?? $order['status']) ?></span></td><td class="revenue"><?= $formatMoney($order['total_amount']) ?></td><td class="muted"><?= $escape(date('d/m/Y', strtotime($order['order_date']))) ?></td></tr><?php endforeach; ?>
    </tbody></table></div><?php endif; ?>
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
.revenue-overview{display:flex;justify-content:space-between;align-items:center;gap:24px;background:#30382b;color:#fff;padding:27px 30px;margin:27px 0 18px;border-radius:5px}.revenue-overview-copy>span{font-size:9px;letter-spacing:.16em;color:#c0c9b5}.revenue-overview h2{font:500 23px 'Playfair Display',Georgia,serif;margin:8px 0}.revenue-overview p{font-size:11px;color:#d0d4ca;margin:0}.revenue-overview-data{text-align:right}.revenue-total{font:500 33px 'Playfair Display',Georgia,serif}.revenue-metrics{display:flex;justify-content:flex-end;gap:24px;margin-top:12px}.revenue-metrics div{display:grid;gap:4px}.revenue-metrics span{font-size:9px;color:#c0c9b5}.revenue-metrics strong{font-size:11px}.dashboard-periods{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:18px}.period-card{min-width:0;padding:16px;background:#fafaf8;border:1px solid #efefe9}.period-card h3{font:600 12px 'DM Sans',Arial,sans-serif;margin:0 0 14px}.period-bars{display:grid;gap:10px}.period-row{display:grid;grid-template-columns:48px minmax(35px,1fr) auto;align-items:center;gap:8px;font-size:9px}.period-row>span{color:#777b71}.period-row strong{font-size:9px;font-weight:600;white-space:nowrap}.period-track{height:6px;border-radius:5px;background:#e9ebe5;overflow:hidden}.period-track i{display:block;height:100%;background:#778569;border-radius:5px}.dashboard-columns{display:grid;grid-template-columns:minmax(0,1.2fr) minmax(0,.8fr);gap:20px}.dashboard-columns .panel{min-width:0}@media(max-width:1050px){.dashboard-periods{grid-template-columns:1fr}.dashboard-columns{grid-template-columns:1fr}}@media(max-width:600px){.revenue-overview{align-items:flex-start;flex-direction:column;padding:22px}.revenue-overview-data{text-align:left}.revenue-metrics{justify-content:flex-start}.period-row{grid-template-columns:42px minmax(25px,1fr) auto}.period-row strong{font-size:8px}}
</style>
