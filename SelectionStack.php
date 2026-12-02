<?php
class SelectionStack {
  private array $items = [];

  public function push(array $item): void {
    $this->items[] = $item;
  }

  public function pop(): ?array {
    if (empty($this->items)) return null;
    return array_pop($this->items);
  }

  public function peek(): ?array {
    if (empty($this->items)) return null;
    return $this->items[count($this->items) - 1];
  }

  public function size(): int {
    return count($this->items);
  }

  public function clear(): void {
    $this->items = [];
  }
}