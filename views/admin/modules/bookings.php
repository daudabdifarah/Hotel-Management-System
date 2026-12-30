<?php
require_once __DIR__ . '/../../../models/crud.php';
require_once __DIR__ . '/../../../config/config.php';
$pageTitle = 'Booking Management'; $pageSubtitle = 'Reservations, check-ins and check-outs'; $currentPage = 'bookings';
require_once FRONTEND_PATH . '/includes/admin/header.php';
require_once FRONTEND_PATH . '/includes/admin/crud.php';
require_once ROOT_PATH . '/models/bookings.php';

$customers = customer_options();
$rooms = [];
foreach (room_options() as $r) {
    $rooms[$r['id']] = 'Room ' . $r['room_number'] . ' - ' . $r['room_type'] . ' (' . money($r['price']) . '/night)' . ($r['status'] === 'Maintenance' ? ' - maintenance' : '');
}
crud_render([
  'module' => 'bookings', 'title' => 'Booking', 'label_key' => 'customer_name',
  'columns' => [
    ['key'=>'customer_name','label'=>'Customer','type'=>'avatar'],
    ['key'=>'room_number','label'=>'Room'],
    ['key'=>'check_in','label'=>'Check-in','type'=>'date'], ['key'=>'check_out','label'=>'Check-out','type'=>'date'],
    ['key'=>'total_price','label'=>'Total','type'=>'money'],
    ['key'=>'status','label'=>'Status','type'=>'status'],
  ],
  'view' => [
    ['key'=>'id','label'=>'Booking #'], ['key'=>'customer_name','label'=>'Customer'], ['key'=>'room_number','label'=>'Room'], ['key'=>'room_type','label'=>'Room type','type'=>'pill'],
    ['key'=>'check_in','label'=>'Check-in','type'=>'date'], ['key'=>'check_out','label'=>'Check-out','type'=>'date'],
    ['key'=>'total_price','label'=>'Total','type'=>'money'], ['key'=>'paid','label'=>'Paid so far','type'=>'money'], ['key'=>'status','label'=>'Status','type'=>'status'],
  ],
  'filters' => ['status' => BOOKING_STATUSES],
  'extra' => [
    ['key'=>'confirm','icon'=>'bi-check2-circle','title'=>'Confirm','class'=>'btn-soft-success','perm'=>'bookings.confirm','endpoint'=>'changeBookingStatus',
     'params'=>['action'=>'confirm'],'confirm'=>"Confirm {name}'s booking? The room will be reserved.",'when'=>['field'=>'status','in'=>['Pending']]],
    ['key'=>'checkin','icon'=>'bi-box-arrow-in-right','title'=>'Check-in','class'=>'btn-soft-info','perm'=>'bookings.checkin','endpoint'=>'changeBookingStatus',
     'params'=>['action'=>'checkin'],'confirm'=>'Check in {name} now?','when'=>['field'=>'status','in'=>['Confirmed']]],
    ['key'=>'complete','icon'=>'bi-box-arrow-right','title'=>'Check-out','class'=>'btn-soft-warning','perm'=>'bookings.checkout','endpoint'=>'changeBookingStatus',
     'params'=>['action'=>'complete'],'confirm'=>'Check out {name} and complete the booking?','when'=>['field'=>'status','in'=>['Confirmed']]],
    ['key'=>'cancel','icon'=>'bi-x-circle','title'=>'Cancel','class'=>'btn-soft-danger','perm'=>'bookings.cancel','endpoint'=>'changeBookingStatus',
     'params'=>['action'=>'cancel'],'confirm'=>"Cancel {name}'s booking?",'when'=>['field'=>'status','in'=>['Pending','Confirmed']]],
  ],
  'fields' => [
    ['name'=>'customer_id','placeholder'=>'Select customer...','label'=>'Customer','type'=>'select','options'=>$customers,'required'=>true],
    ['name'=>'room_id','placeholder'=>'Select room...','label'=>'Room','type'=>'select','options'=>$rooms,'required'=>true],
    ['name'=>'check_in','label'=>'Check-in','type'=>'date','required'=>true],
    ['name'=>'check_out','label'=>'Check-out','type'=>'date','required'=>true,'hint'=>'The total price is calculated automatically: room price x nights.'],
  ],
]);
$extraScripts = [asset('js/crud.js')];
require_once FRONTEND_PATH . '/includes/admin/footer.php';
