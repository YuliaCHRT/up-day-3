<?php
interface Renderable {
    public function render();
}

abstract class MediaItem {
    public $title;
    public $year;
    public $isBorrowed = false; 

    public function __construct($title, $year) {
        $this->title = $title;
        $this->year  = (int)$year;
    }

    abstract public function getType();

    public function matches($query) {
        return $query === "" || mb_stripos($this->title, $query) !== false;
    }

    public function getAge() {
        return (int)date("Y") - $this->year;
    }

    public function toggleBorrow() {
        $this->isBorrowed = !$this->isBorrowed;
    }
}

class Book extends MediaItem implements Renderable {
    public $author;

    public function __construct($title, $year, $author) {
        parent::__construct($title, $year);
        $this->author = $author;
    }

    public function getType() { return "Книга"; }

    public function matches($query) {
        return parent::matches($query) || mb_stripos($this->author, $query) !== false;
    }

    public function render() {
        $t = htmlspecialchars($this->title);
        $a = htmlspecialchars($this->author);
        $style = $this->isBorrowed ? "background:#f3f4f6; color:gray;" : "";
        $status = $this->isBorrowed ? " <span style='color:red'>[на руках]</span>" : "";
        
        return "<div class='card-item' style='$style'><b>📕 $t</b>$status<br>"
             . "{$this->getType()} • $a • {$this->year} г.<br>"
             . "<small>Возраст издания: {$this->getAge()} лет</small></div>";
    }
}

class Magazine extends MediaItem implements Renderable  {
    public $number;

    public function __construct($title, $year, $number) {
        parent::__construct($title, $year);
        $this->number = (int)$number;
    }

    public function getType() { return "Журнал"; }

    public function render() {
        $t = htmlspecialchars($this->title);
        $style = $this->isBorrowed ? "background:#f3f4f6; color:gray;" : "";
        $status = $this->isBorrowed ? " <span style='color:red'>[на руках]</span>" : "";

        return "<div class='card-item' style='$style'><b>📰 $t</b>$status<br>"
             . "{$this->getType()} • №{$this->number} • {$this->year} г.</div>";
    }
}

class Dvd extends MediaItem implements Renderable {
    public $duration;

    public function __construct($title, $year, $duration) {
        parent::__construct($title, $year);
        $this->duration = (int)$duration;
    }

    public function getType() { return "DVD"; }

    public function render() {
        $t = htmlspecialchars($this->title);
        $style = $this->isBorrowed ? "background:#f3f4f6; color:gray;" : "";
        $status = $this->isBorrowed ? " <span style='color:red'>[на руках]</span>" : "";

        return "<div class='card-item' style='$style'><b>🎬 $t</b>$status<br>"
             . "{$this->getType()} • {$this->duration} мин. • {$this->year} г.</div>";
    }
}

class Library {
    private $items = [];
    private $file = "library.json";

    public function add(MediaItem $item) {
        $this->items[] = $item;
    }

    public function all() {
        return $this->items;
    }

    public function search($query) {
        $result = [];
        foreach ($this->items as $item) {
            if ($item->matches(trim($query))) $result[] = $item;
        }
        return $result;
    }

    public function stats() {
        $books = 0;
        $magazines = 0;
        $dvds = 0;
        foreach ($this->items as $item) {
            if ($item instanceof Book) $books++;
            elseif ($item instanceof Magazine) $magazines++;
            elseif ($item instanceof Dvd) $dvds++;
        }
        return [
            'books' => $books,
            'magazines' => $magazines,
            'dvds' => $dvds
        ];
    }

    public function sortByYear() {
        usort($this->items, function($a, $b) {
            return $a->year <=> $b->year;
        });
    }

    public function count() {
        return count($this->items);
    }

    // Получение элемента по индексу (для выдачи/возврата)
    public function getByIndex($index) {
        return isset($this->items[$index]) ? $this->items[$index] : null;
    }

    public function save() {
        $data = [];
        foreach ($this->items as $item) {
            $arr = $this->itemToArray($item);
            // Сохраняем статус выдачи
            $arr['isBorrowed'] = $item->isBorrowed; 
            $data[] = $arr;
        }
        file_put_contents($this->file,
            json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
    }

    public function load() {
        if (!file_exists($this->file)) return;
        $data = json_decode(file_get_contents($this->file), true);
        foreach ($data ?? [] as $a) {
            $type = $a["type"];
            if ($type === "book") {
                $obj = new Book($a["title"], $a["year"], $a["author"]);
            } elseif ($type === "magazine") {
                $obj = new Magazine($a["title"], $a["year"], $a["number"]);
            } elseif ($type === "dvd") {
                $obj = new Dvd($a["title"], $a["year"], $a["duration"]);
            } else {
                continue;
            }

            if (isset($a['isBorrowed'])) {
                $obj->isBorrowed = $a['isBorrowed'];
            }
            
            $this->items[] = $obj;
        }
    }

    private function itemToArray(MediaItem $item) {
        if ($item instanceof Book) {
            return ["type" => "book", "title" => $item->title,
                    "year" => $item->year, "author" => $item->author];
        }
        if ($item instanceof Magazine) {
            return ["type" => "magazine", "title" => $item->title,
                    "year" => $item->year, "number" => $item->number];
        }
        if ($item instanceof Dvd) {
            return ["type" => "dvd", "title" => $item->title,
                    "year" => $item->year, "duration" => $item->duration];
        }
        return [];
    }
}
$lib = new Library();
$lib->load();

// Обработка добавления
if (isset($_POST["title"])) {
    $type = $_POST["type"];
    $title = trim($_POST["title"]);
    $year = (int)$_POST["year"];
    
    if ($title !== "") {
        if ($type === "book") {
            $lib->add(new Book($title, $year, trim($_POST["author"])));
        } elseif ($type === "magazine") {
            $lib->add(new Magazine($title, $year, (int)$_POST["number"]));
        } elseif ($type === "dvd") {
            $lib->add(new Dvd($title, $year, (int)$_POST["duration"]));
        }
        $lib->save();
        header("Location: index.php");
        exit;
    }
}
if (isset($_GET["borrow"])) {
    $index = (int)$_GET["borrow"];
    $item = $lib->getByIndex($index);
    if ($item) {
        $item->toggleBorrow();
        $lib->save();
    }
    header("Location: index.php");
    exit;
}

if (isset($_GET["sort"]) && $_GET["sort"] === "year") {
    $lib->sortByYear();
}

$query = $_GET["q"] ?? "";
$items = $lib->search($query);
$stats = $lib->stats();
?>

<!DOCTYPE html>
<html lang="ru">
<head>
  <meta charset="UTF-8">
  <title>Библиотека</title>
  <style>
    body { font-family: sans-serif; max-width: 700px; margin: 20px auto; }
    .card-item { border: 1px solid #ddd; padding: 10px; margin: 10px 0; border-radius: 5px; }
    input, select, button { margin: 5px 0; padding: 5px; }
    a { margin-left: 10px; text-decoration: none; color: #047857; }
    .stats { background: #eee; padding: 10px; border-radius: 5px; margin-bottom: 20px; }
  </style>
</head>
<body>
  <h1>Библиотека</h1>
  <div class="stats">
    Книг: <?= $stats['books'] ?> | 
    Журналов: <?= $stats['magazines'] ?> | 
    DVD: <?= $stats['dvds'] ?>
    <a href="?sort=year">Сортировать по году</a>
  </div>

  <form method="post">
    <input type="text" name="title" placeholder="Название..." required>
    <input type="number" name="year" placeholder="Год" style="width: 60px" required>
    
    <select name="type" id="typeSelect" onchange="toggleFields()">
      <option value="book">Книга</option>
      <option value="magazine">Журнал</option>
      <option value="dvd">DVD</option>
    </select>

    <!-- Поля для разных типов -->
    <span id="field-author">
        <input type="text" name="author" placeholder="Автор">
    </span>
    <span id="field-number" style="display:none">
        <input type="number" name="number" placeholder="№ выпуска">
    </span>
    <span id="field-duration" style="display:none"> <!-- --- НОВОЕ: Поле длительности -->
        <input type="number" name="duration" placeholder="Минуты">
    </span>

    <button type="submit">Добавить</button>
  </form>

  <form method="get" style="margin-bottom: 20px;">
    <input type="text" name="q" placeholder="Поиск..." value="<?= htmlspecialchars($query) ?>">
    <button type="submit">Искать</button>
  </form>

  <?php foreach ($items as $index => $item): ?>
    <?php $realIndex = array_search($item, $lib->all(), true); ?>
    <?= $item->render() ?>
    <a href="?borrow=<?= $realIndex ?>">
        <?= $item->isBorrowed ? "Вернуть" : "Выдать" ?>
    </a>
  <?php endforeach; ?>

  <script>
    // Простой скрипт для переключения полей формы
    function toggleFields() {
        const type = document.getElementById('typeSelect').value;
        document.getElementById('field-author').style.display = type === 'book' ? 'inline' : 'none';
        document.getElementById('field-number').style.display = type === 'magazine' ? 'inline' : 'none';
        document.getElementById('field-duration').style.display = type === 'dvd' ? 'inline' : 'none';
    }
  </script>
</body>
</html>