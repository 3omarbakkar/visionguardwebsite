<?php
// Account suspension for registered customers (customers.blocked). A suspended customer cannot sign in,
// is signed out on their next request, cannot place orders (checkout needs a signed-in account) and gets no
// password-reset email. Nothing is deleted: orders and the account stay, and the owner can re-enable it.
// Every helper fails OPEN: if the column cannot be read, nobody is treated as suspended, so a database hiccup
// can never lock real customers out.

/** Adds customers.blocked when missing. Returns true when the column is usable. Cached per request. */
function vg_cust_blocked_ensure(PDO $pdo): bool {
    static $ok = null;
    if ($ok !== null) return $ok;
    try {
        if (!$pdo->query("SHOW COLUMNS FROM customers LIKE 'blocked'")->fetch()) {
            $pdo->exec("ALTER TABLE customers ADD COLUMN blocked TINYINT(1) NOT NULL DEFAULT 0");
        }
        $ok = true;
    } catch (Throwable $e) {
        error_log('Vision Guard customers.blocked: ' . $e->getMessage());
        $ok = false;
    }
    return $ok;
}

/** True when this customer id is suspended. False on any problem (fail open). */
function vg_cust_is_blocked(PDO $pdo, int $id): bool {
    if ($id <= 0) return false;
    try {
        $s = $pdo->prepare('SELECT blocked FROM customers WHERE id = ?');
        $s->execute([$id]);
        return (int)$s->fetchColumn() === 1;
    } catch (Throwable $e) {
        return false;
    }
}
