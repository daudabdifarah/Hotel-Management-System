<?php
require_once __DIR__ . '/../../../config/config.php';
$pageTitle = 'Room Management'; $pageSubtitle = 'Rooms, rates and availability'; $currentPage = 'rooms';
require_once FRONTEND_PATH . '/includes/admin/header.php';
require_once FRONTEND_PATH . '/includes/admin/crud.php';
require_once ROOT_PATH . '/models/rooms.php';

$types = array_values(array_unique(array_merge(room_types(), ['Standard', 'Deluxe', 'Family', 'Executive Suite', 'Presidential'])));
sort($types);
crud_render([
  'module' => 'rooms', 'title' => 'Room', 'label_key' => 'room_number',
  'columns' => [
    ['key'=>'room_number','label'=>'Room No.'],
    ['key'=>'room_type','label'=>'Type','type'=>'pill'],
    ['key'=>'price','label'=>'Price / Night','type'=>'money'],
    ['key'=>'status','label'=>'Status','type'=>'status'],
  ],
  'filters' => ['room_type' => ['label'=>'Types','options'=>room_types()], 'status' => ROOM_STATUSES],
  'extra' => [
    ['key'=>'maintenance','icon'=>'bi-tools','title'=>'Set maintenance','class'=>'btn-soft-warning','perm'=>'rooms.edit','endpoint'=>'setRoomStatus',
     'params'=>['status'=>'Maintenance'],'confirm'=>'Put room {name} under maintenance? It will not be bookable.','when'=>['field'=>'status','in'=>['Available']]],
    ['key'=>'available','icon'=>'bi-check2-circle','title'=>'Set available','class'=>'btn-soft-success','perm'=>'rooms.edit','endpoint'=>'setRoomStatus',
     'params'=>['status'=>'Available'],'confirm'=>'Make room {name} available again?','when'=>['field'=>'status','in'=>['Maintenance']]],
  ],
  'fields' => [
    ['name'=>'room_number','placeholder'=>'e.g. 101','label'=>'Room number','required'=>true],
    ['name'=>'room_type','placeholder'=>'Select or type a room type','label'=>'Room type','required'=>true,'list'=>$types,'hint'=>'Pick a suggestion or type a new one.'],
    ['name'=>'price','placeholder'=>'e.g. 120.00','label'=>'Price per night','type'=>'number','required'=>true],
    ['name'=>'status','placeholder'=>'Select status...','label'=>'Status','type'=>'select','options'=>['Available','Maintenance'],'required'=>true,
     'hint'=>'"Booked" is set automatically from confirmed bookings.'],
  ],
]);
$extraScripts = [asset('js/crud.js')];
require_once FRONTEND_PATH . '/includes/admin/footer.php';
