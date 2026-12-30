<?php
require_once __DIR__ . '/../../../models/crud.php';
require_once __DIR__ . '/../../../config/config.php';
$pageTitle = 'Payment Management'; $pageSubtitle = 'Payments, methods and refunds'; $currentPage = 'payments';
require_once FRONTEND_PATH . '/includes/admin/header.php';
require_once FRONTEND_PATH . '/includes/admin/crud.php';
require_once ROOT_PATH . '/models/payments.php';

$bookings = [];
foreach (payment_booking_options() as $b) {
    $bookings[$b['id']] = '#' . $b['id'] . ' - ' . $b['full_name'] . ' (Room ' . $b['room_number'] . ', ' . money($b['total_price']) . ', ' . $b['status'] . ')';
}
?>
<div class="row g-3 mb-4" id="paySummary" data-url="<?= API_URL ?>/payments.php?action=">
  <div class="col-md-4"><div class="stat-card"><span class="stat-icon green"><i class="bi bi-check2-circle"></i></span><div><span class="label">Paid</span><h3 id="sum_paid">...</h3></div></div></div>
  <div class="col-md-4"><div class="stat-card"><span class="stat-icon gold"><i class="bi bi-hourglass-split"></i></span><div><span class="label">Pending</span><h3 id="sum_pending">...</h3></div></div></div>
  <div class="col-md-4"><div class="stat-card"><span class="stat-icon navy"><i class="bi bi-arrow-counterclockwise"></i></span><div><span class="label">Refunded</span><h3 id="sum_refunded">...</h3></div></div></div>
</div>
<?php
crud_render([
  'module' => 'payments', 'title' => 'Payment', 'label_key' => 'customer_name',
  'columns' => [
    ['key'=>'booking_id','label'=>'Booking'], ['key'=>'customer_name','label'=>'Customer','type'=>'avatar'],
    ['key'=>'amount','label'=>'Amount','type'=>'money'], ['key'=>'payment_method','label'=>'Method','type'=>'pill'],
    ['key'=>'payment_date','label'=>'Date','type'=>'date'], ['key'=>'status','label'=>'Status','type'=>'status'],
  ],
  'view' => [
    ['key'=>'id','label'=>'Payment #'], ['key'=>'booking_id','label'=>'Booking #'], ['key'=>'customer_name','label'=>'Customer'], ['key'=>'room_number','label'=>'Room'],
    ['key'=>'check_in','label'=>'Check-in','type'=>'date'], ['key'=>'check_out','label'=>'Check-out','type'=>'date'],
    ['key'=>'total_price','label'=>'Booking total','type'=>'money'], ['key'=>'amount','label'=>'Amount','type'=>'money'],
    ['key'=>'payment_method','label'=>'Method','type'=>'pill'], ['key'=>'payment_date','label'=>'Date','type'=>'date'], ['key'=>'status','label'=>'Status','type'=>'status'],
  ],
  'filters' => ['payment_method' => ['label'=>'Methods','options'=>PAYMENT_METHODS], 'status' => PAYMENT_STATUSES],
  'extra' => [
    ['key'=>'paid','icon'=>'bi-check2-circle','title'=>'Mark paid','class'=>'btn-soft-success','perm'=>'payments.edit','endpoint'=>'setPaymentStatus',
     'params'=>['status'=>'Paid'],'confirm'=>'Mark this payment from {name} as Paid?','when'=>['field'=>'status','in'=>['Pending']]],
    ['key'=>'refund','icon'=>'bi-arrow-counterclockwise','title'=>'Refund','class'=>'btn-soft-warning','perm'=>'payments.edit','endpoint'=>'setPaymentStatus',
     'params'=>['status'=>'Refunded'],'confirm'=>'Refund this payment from {name}?','when'=>['field'=>'status','in'=>['Paid','Pending']]],
  ],
  'fields' => [
    ['name'=>'booking_id','placeholder'=>'Select booking...','label'=>'Booking','type'=>'select','options'=>$bookings,'required'=>true,'col'=>12],
    ['name'=>'amount','placeholder'=>'e.g. 250.00','label'=>'Amount','type'=>'number','required'=>true,'hint'=>'Cannot exceed the balance due on the booking.'],
    ['name'=>'payment_method','placeholder'=>'Select payment method...','label'=>'Payment method','type'=>'select','options'=>PAYMENT_METHODS,'required'=>true],
    ['name'=>'payment_date','label'=>'Payment date','type'=>'date','required'=>true,'hint'=>'Must be the check-out date of the booking.'],
    ['name'=>'status','placeholder'=>'Select status...','label'=>'Status','type'=>'select','options'=>['Paid'],'required'=>true],
  ],
]);
$extraScripts = [asset('js/crud.js')];
require_once FRONTEND_PATH . '/includes/admin/footer.php';
