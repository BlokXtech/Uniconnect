<?php
include('mysql.php');
include('functions.php');
session_start();

if (!isset($_SESSION['left']) || !isset($_SESSION['right'])) {
    header("Location: girls.php");
    exit;
}

$winnerId = (int) $_SESSION['left'];
$loserId  = (int) $_SESSION['right'];

$connection->begin_transaction();

try {

    // Get winner
    $stmt = $connection->prepare("SELECT image_id, score FROM images WHERE image_id = ?");
    $stmt->bind_param("i", $winnerId);
    $stmt->execute();
    $winner = $stmt->get_result()->fetch_object();

    // Get loser
    $stmt = $connection->prepare("SELECT image_id, score FROM images WHERE image_id = ?");
    $stmt->bind_param("i", $loserId);
    $stmt->execute();
    $loser = $stmt->get_result()->fetch_object();

    if (!$winner || !$loser) {
        throw new Exception("Invalid IDs");
    }

    // Calculate Elo
    $winner_expected = expected($loser->score, $winner->score);
    $winner_new_score = win($winner->score, $winner_expected);

    $loser_expected = expected($winner->score, $loser->score);
    $loser_new_score = loss($loser->score, $loser_expected);

    // Update winner
    $stmt = $connection->prepare(
        "UPDATE images SET score=?, wins=wins+1 WHERE image_id=?"
    );
    $stmt->bind_param("ii", $winner_new_score, $winnerId);
    $stmt->execute();

    // Update loser
    $stmt = $connection->prepare(
        "UPDATE images SET score=?, losses=losses+1 WHERE image_id=?"
    );
    $stmt->bind_param("ii", $loser_new_score, $loserId);
    $stmt->execute();

    // Insert battle
    $stmt = $connection->prepare(
        "INSERT INTO battles (winner, loser) VALUES (?, ?)"
    );
    $stmt->bind_param("ii", $winnerId, $loserId);
    $stmt->execute();

    $connection->commit();

} catch (Exception $e) {
    $connection->rollback();
}

session_destroy();
header("Location: girls.php");
exit;
