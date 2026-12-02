<?php
class Seat {
  public string $id;
  public string $rowChar;
  public int $rowIdx;
  public int $col;
  public int $price;
  public float $distance;
  public float $elevation;
  public float $offsetX;
  public int $hAngle;
  public int $vAngle;

  public function __construct(string $rowChar, int $rowIdx, int $col) {
    $this->id = $rowChar . $col;
    $this->rowChar = $rowChar;
    $this->rowIdx = $rowIdx;
    $this->col = $col;
    $this->price = $rowIdx <= 1 ? 40000 : ($rowIdx <= 3 ? 50000 : 60000);
    $this->distance = round(5.5 + ($rowIdx * 2.0), 1);
    $this->elevation = round($rowIdx * 0.45, 2);
    $this->offsetX = $col - 5.5;
    $this->hAngle = (int) round($this->offsetX * 6.5);
    $this->vAngle = (int) round((atan2(1.6 - $this->elevation, $this->distance) * 180) / M_PI);
  }

  public function isSweetSpot(): bool {
    return ($this->rowIdx === 3 || $this->rowIdx === 4) && $this->col >= 4 && $this->col <= 7;
  }

  public function getPovAnalysis(): array {
    if ($this->isSweetSpot()) {
      return [
        'label' => 'Sweet Spot',
        'cls' => 'comfort-sweet',
        'note' => 'Posisi terbaik di studio! Lantai menanjak memberi garis pandang bersih, jarak pas, dan sudut lurus.'
      ];
    }
    if ($this->rowIdx === 0 || abs($this->offsetX) >= 3.5) {
      return [
        'label' => $this->rowIdx === 0 ? 'Mendongak / Dekat' : 'Sudut Miring',
        'cls' => 'comfort-warn',
        'note' => $this->rowIdx === 0
          ? 'Baris paling depan (posisi terendah) membuat layar tampak sangat besar dan kepala perlu mendongak (~' . abs($this->vAngle) . '°).'
          : 'Posisi berada di sisi pinggir studio sehingga sudut layar terlihat miring ke samping.'
      ];
    }
    return [
      'label' => 'Nyaman',
      'cls' => 'comfort-good',
      'note' => $this->vAngle < -2
        ? 'Posisi lantai lebih tinggi sehingga sudut pandang sedikit menukik (~' . abs($this->vAngle) . '°), tetap nyaman dan jelas.'
        : 'Visibilitas layar nyaman dengan kombinasi ketinggian lantai dan sudut pandang yang seimbang.'
    ];
  }

  public function toArray(): array {
    return [
      'id' => $this->id,
      'rowChar' => $this->rowChar,
      'rowIdx' => $this->rowIdx,
      'col' => $this->col,
      'price' => $this->price,
      'distance' => number_format($this->distance, 1, '.', ''),
      'elevation' => number_format($this->elevation, 2, '.', ''),
      'offsetX' => $this->offsetX,
      'hAngle' => $this->hAngle,
      'vAngle' => $this->vAngle,
      'isSweetSpot' => $this->isSweetSpot(),
      'pov' => $this->getPovAnalysis()
    ];
  }
}