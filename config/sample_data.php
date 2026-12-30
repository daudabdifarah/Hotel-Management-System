<?php
// Sample data for the public website
return [

'facilities' => [
  ['icon'=>'bi-wifi','title'=>'High-Speed Wi-Fi','text'=>'Fast, free internet throughout the hotel.'],
  ['icon'=>'bi-water','title'=>'Infinity Pool','text'=>'Rooftop pool open from sunrise to midnight.'],
  ['icon'=>'bi-cup-hot','title'=>'Fine Dining','text'=>'International and local cuisine by award-winning chefs.'],
  ['icon'=>'bi-heart-pulse','title'=>'Spa & Wellness','text'=>'Massage, sauna and a fully equipped fitness center.'],
  ['icon'=>'bi-car-front','title'=>'Free Parking','text'=>'Secure valet and self-parking for all guests.'],
  ['icon'=>'bi-shield-check','title'=>'24/7 Security','text'=>'Round-the-clock security and front-desk support.'],
],

'gallery' => [
  ['src'=>'https://images.unsplash.com/photo-1566073771259-6a8506099945?auto=format&fit=crop&w=1000&q=80','alt'=>'Hotel exterior and pool'],
  ['src'=>'https://images.unsplash.com/photo-1551882547-ff40c63fe5fa?auto=format&fit=crop&w=1000&q=80','alt'=>'Hotel lobby'],
  ['src'=>'https://images.unsplash.com/photo-1571896349842-33c89424de2d?auto=format&fit=crop&w=1000&q=80','alt'=>'Swimming pool'],
  ['src'=>'https://images.unsplash.com/photo-1520250497591-112f2f40a3f4?auto=format&fit=crop&w=1000&q=80','alt'=>'Resort view'],
  ['src'=>'https://images.unsplash.com/photo-1445019980597-93fa8acb246c?auto=format&fit=crop&w=1000&q=80','alt'=>'Poolside lounge'],
  ['src'=>'https://images.unsplash.com/photo-1542314831-068cd1dbfeeb?auto=format&fit=crop&w=1000&q=80','alt'=>'Hotel at dusk'],
],

'services' => [
  ['icon'=>'bi-cup-hot','title'=>'Restaurant & Bar','text'=>'International and local dishes, a rooftop bar and private dining.','image'=>'https://images.unsplash.com/photo-1414235077428-338989a2e8c0?auto=format&fit=crop&w=900&q=80'],
  ['icon'=>'bi-flower1','title'=>'Spa & Wellness','text'=>'Massage, steam room, sauna and a fully equipped fitness center.','image'=>'https://images.unsplash.com/photo-1540555700478-4be289fbecef?auto=format&fit=crop&w=900&q=80'],
  ['icon'=>'bi-car-front','title'=>'Airport Transfer','text'=>'Comfortable pick-up and drop-off, available around the clock.','image'=>'https://images.unsplash.com/photo-1449965408869-eaa3f722e40d?auto=format&fit=crop&w=900&q=80'],
  ['icon'=>'bi-easel','title'=>'Conference Rooms','text'=>'Modern meeting spaces with projectors, Wi-Fi and catering.','image'=>'https://images.unsplash.com/photo-1431540015161-0bf868a2d407?auto=format&fit=crop&w=900&q=80'],
  ['icon'=>'bi-balloon-heart','title'=>'Events & Weddings','text'=>'An elegant hall for weddings, receptions and celebrations.','image'=>'https://images.unsplash.com/photo-1519167758481-83f550bb49b3?auto=format&fit=crop&w=900&q=80'],
  ['icon'=>'bi-basket','title'=>'Laundry & Room Service','text'=>'Same-day laundry and 24-hour in-room dining.','image'=>'https://images.unsplash.com/photo-1584132967334-10e028bd69f7?auto=format&fit=crop&w=900&q=80'],
],

'team' => [
  ['name'=>'Abdirahman Noor','role'=>'General Manager','photo'=>'https://randomuser.me/api/portraits/men/75.jpg'],
  ['name'=>'Layla Ahmed','role'=>'Head of Guest Relations','photo'=>'https://randomuser.me/api/portraits/women/65.jpg'],
  ['name'=>'Marco Bellini','role'=>'Executive Chef','photo'=>'https://randomuser.me/api/portraits/men/52.jpg'],
  ['name'=>'Sahra Mohamud','role'=>'Spa Director','photo'=>'https://randomuser.me/api/portraits/women/33.jpg'],
],

'testimonials' => [
  ['name'=>'Amina Yusuf','title'=>'Business Traveler','rating'=>5,
   'text'=>'Impeccable service from check-in to check-out. The room was spotless and the team anticipated every need. Easily the best stay of my year.',
   'photo'=>'https://randomuser.me/api/portraits/women/44.jpg'],
  ['name'=>'Daniel Carter','title'=>'Honeymoon Guest','rating'=>5,
   'text'=>'We celebrated our honeymoon here and it was magical. The suite, the dinner and the staff made it unforgettable.',
   'photo'=>'https://randomuser.me/api/portraits/men/32.jpg'],
  ['name'=>'Fatima Hassan','title'=>'Family Vacation','rating'=>4,
   'text'=>'Our kids loved the pool and we loved the family suite. Spacious, safe and so welcoming. We are already planning our return.',
   'photo'=>'https://randomuser.me/api/portraits/women/68.jpg'],
],

// Sawirka iyo faahfaahinta nooc kasta oo qol ah
'room_catalog' => [
  'standard' => ['title'=>'Classic Standard Room','capacity'=>2,'size'=>28,'bed'=>'1 Queen Bed',
    'image'=>'https://images.unsplash.com/photo-1631049307264-da0ec9d70304?auto=format&fit=crop&w=900&q=80',
    'description'=>'A calm and elegant room with warm tones, a plush queen bed and everything you need for a restful stay.',
    'amenities'=>['Free Wi-Fi','Air Conditioning','Smart TV','Mini Bar']],
  'deluxe' => ['title'=>'Deluxe King Room','capacity'=>2,'size'=>38,'bed'=>'1 King Bed',
    'image'=>'https://images.unsplash.com/photo-1618773928121-c32242e63f39?auto=format&fit=crop&w=900&q=80',
    'description'=>'Spacious luxury with a king bed, a private work desk and sweeping city views from floor-to-ceiling windows.',
    'amenities'=>['Free Wi-Fi','City View','Smart TV','Coffee Machine','Bathtub']],
  'family' => ['title'=>'Family Comfort Suite','capacity'=>4,'size'=>52,'bed'=>'2 Queen Beds',
    'image'=>'https://images.unsplash.com/photo-1590490360182-c33d57733427?auto=format&fit=crop&w=900&q=80',
    'description'=>'Two queen beds and a generous living area, designed so the whole family can relax together.',
    'amenities'=>['Free Wi-Fi','Living Area','Smart TV','Mini Fridge','Balcony']],
  'executive suite' => ['title'=>'Executive Suite','capacity'=>3,'size'=>65,'bed'=>'1 King Bed + Sofa Bed',
    'image'=>'https://images.unsplash.com/photo-1578683010236-d716f9a3f461?auto=format&fit=crop&w=900&q=80',
    'description'=>'A separate lounge, marble bathroom and exclusive lounge access for guests who expect the finest.',
    'amenities'=>['Free Wi-Fi','Lounge Access','Marble Bathroom','Nespresso','Butler Service']],
  'presidential' => ['title'=>'Presidential Suite','capacity'=>4,'size'=>120,'bed'=>'1 King Bed + Living Room',
    'image'=>'https://images.unsplash.com/photo-1582719478250-c89cae4dc85b?auto=format&fit=crop&w=900&q=80',
    'description'=>'Our signature suite: panoramic terrace, private dining room, jacuzzi and 24-hour personal concierge.',
    'amenities'=>['Private Terrace','Jacuzzi','Dining Room','Concierge','Airport Transfer']],
  'default' => ['title'=>'Hotel Room','capacity'=>2,'size'=>30,'bed'=>'1 Bed',
    'image'=>'https://images.unsplash.com/photo-1455587734955-081b22074882?auto=format&fit=crop&w=900&q=80',
    'description'=>'A comfortable room with modern amenities for a pleasant stay.',
    'amenities'=>['Free Wi-Fi','Air Conditioning','Smart TV']],
],
];
