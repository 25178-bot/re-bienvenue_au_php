<?php
echo view('accueil', ['timeline' => $timeline, 'stats' => $stats]);
echo view('salles', ['rooms' => $rooms, 'embedded' => true]);
echo view('_machine', ['timeline' => $timeline]);
echo view('souvenirs', $souvenirs + ['embedded' => true]);
echo view('guide', $guide + ['embedded' => true]);
echo view('livre-or', $guestbook + ['embedded' => true]);
