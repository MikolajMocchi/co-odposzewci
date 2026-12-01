
<?php

interface DatabaseActions {
    public function getAll($table);
    public function getById($table, $id);
    public function getSingle($table, $id);
    public function getTen($table);
}

abstract class DbConnection {
    protected $conn;

    public function connectToDatabase() {
        $this->conn = mysqli_connect("localhost", "root", "", "kamil");
        return $this->conn;
    }

    abstract public function makeDatabase($databaseName);
    abstract public function makeTable($query);
    abstract public function showTable($table);
    abstract public function changeData($query, $values);
    abstract public function removeTable($table);
}

class MyDatabase extends DbConnection implements DatabaseActions {

    public function makeDatabase($databaseName) {
        return mysqli_query(
            $this->conn,
            "CREATE DATABASE IF NOT EXISTS `$databaseName`"
        );
    }

    public function makeTable($query) {
        return mysqli_query($this->conn, $query);
    }

    public function showTable($table) {
        return mysqli_query($this->conn, "SELECT * FROM `$table`");
    }

    public function changeData($query, $values) {
        $statement = mysqli_prepare($this->conn, $query);

        if (!$statement) {
            return false;
        }

        mysqli_stmt_bind_param($statement, 'is', ...$values);
        return mysqli_stmt_execute($statement);
    }

    public function removeTable($table) {
        return mysqli_query($this->conn, "DROP TABLE `$table`");
    }

    public function getAll($table) {
        return $this->showTable($table);
    }

    public function getById($table, $id) {
        $statement = mysqli_prepare(
            $this->conn,
            "SELECT * FROM `$table` WHERE id = ?"
        );

        mysqli_stmt_bind_param($statement, "i", $id);
        mysqli_stmt_execute($statement);

        return mysqli_stmt_get_result($statement);
    }

    public function getSingle($table, $id) {
        $data = $this->getById($table, $id);
        return mysqli_fetch_assoc($data);
    }

    public function getTen($table) {
        return mysqli_query(
            $this->conn,
            "SELECT * FROM `$table` LIMIT 10"
        );
    }
}

class ResultChecker {

    public function display($status, $description) {
        if ($status) {
            echo "[OK] " . $description . "<br>";
        } else {
            echo "[BLAD] " . $description . "<br>";
        }
    }
}


$database = new MyDatabase();
$checker = new ResultChecker();

$connection = $database->connectToDatabase();
$checker->display($connection, "Polaczenie");

$database->makeDatabase("kamil");

mysqli_select_db($connection, "kamil");

$database->makeTable("
    CREATE TABLE IF NOT EXISTS users (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(100),
        email VARCHAR(100)
    )
");



$checker->display(
    $database->changeData(
        "INSERT INTO users (name, email) VALUES (?, ?)",
        ["Kowalenko", "kowalenko@test.pl"]
    ),
    "Dodawanie"
);


$checker->display($database->getAll("users"), "FindAll");

$checker->display($database->getById("users", 1), "Find");

$checker->display($database->getSingle("users", 1), "ReadOne");

$checker->display($database->getTen("users"), "ReadFirstTen");



$checker->display(
    $database->changeData(
        "UPDATE users SET name = ? WHERE id = ?",
        ["Kopytko", 1]
    ),
    "Aktualizacja"
);



$checker->display($database->showTable("users"), "Odczyt");

?>
