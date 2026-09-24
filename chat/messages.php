
<?php

session_start();

include("../db.php");

/* =========================================================
   LOGIN CHECK
========================================================= */

if (!isset($_SESSION['user_id'])) {
    header("Location: ../login_Form/login.php");
    exit();
}

$currentUser = (int) $_SESSION['user_id'];


/* =========================================================
   GET ALL CONVERSATIONS
   One conversation = Other User + Product
========================================================= */

$sql = "
    SELECT
        m.product_id,

        CASE
            WHEN m.sender_id = ? THEN m.receiver_id
            ELSE m.sender_id
        END AS other_user_id,

        MAX(m.id) AS latest_message_id,
        MAX(m.sent_at) AS latest_time

    FROM messages m

    WHERE
        m.sender_id = ?
        OR m.receiver_id = ?

    GROUP BY
        m.product_id,
        CASE
            WHEN m.sender_id = ? THEN m.receiver_id
            ELSE m.sender_id
        END

    ORDER BY latest_time DESC
";


$stmt = mysqli_prepare($conn, $sql);

mysqli_stmt_bind_param(
    $stmt,
    "iiii",
    $currentUser,
    $currentUser,
    $currentUser,
    $currentUser
);

mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);


/* =========================================================
   PAGE
========================================================= */

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <title>Messages | SecondPasal</title>

    <link
        href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap"
        rel="stylesheet"
    >

    <link
        rel="stylesheet"
        href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css"
    >

    <style>

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: "Poppins", sans-serif;
            background: #f5f7f5;
            color: #333;
        }

        .messages-page {
            width: 900px;
            max-width: calc(100% - 40px);

            margin: 40px auto;
        }


        .messages-card {
            background: #fff;

            border: 1px solid #e3e9e3;

            border-radius: 15px;

            overflow: hidden;

            box-shadow:
                0 8px 25px rgba(0,0,0,.05);
        }

        .conversation {
            display: flex;

            align-items: center;

            gap: 15px;

            padding: 17px 20px;

            border-bottom: 1px solid #edf0ed;

            text-decoration: none;

            color: inherit;

            transition: .2s ease;
        }

        .conversation:last-child {
            border-bottom: none;
        }

        .conversation:hover {
            background: #f7faf7;
        }

        .user-icon {
            width: 45px;
            height: 45px;

            min-width: 45px;

            display: flex;

            align-items: center;
            justify-content: center;

            border-radius: 50%;

            background: #edf5ef;

            color: #355e3b;

            font-size: 17px;
        }

        .conversation-info {
            flex: 1;

            min-width: 0;
        }

        .conversation-top {
            display: flex;

            align-items: center;

            justify-content: space-between;

            gap: 15px;
        }

        .conversation-top strong {
            color: #333;

            font-size: 14px;
        }

        .conversation-time {
            color: #999;

            font-size: 9px;

            white-space: nowrap;
        }

        .product-name {
            display: flex;

            align-items: center;

            gap: 5px;

            margin-top: 3px;

            color: #355e3b;

            font-size: 10px;

            font-weight: 600;
        }

        .last-message {
            margin-top: 4px;

            color: #888;

            font-size: 11px;

            white-space: nowrap;

            overflow: hidden;

            text-overflow: ellipsis;
        }

        .conversation-arrow {
            color: #aaa;

            font-size: 12px;
        }

        .empty-messages {
            padding: 70px 20px;

            text-align: center;

            color: #999;
        }

        .empty-messages i {
            display: block;

            margin-bottom: 12px;

            color: #355e3b;

            font-size: 40px;
        }

        .empty-messages h3 {
            color: #355e3b;

            font-size: 17px;

            margin-bottom: 5px;
        }

        .empty-messages p {
            font-size: 11px;
        }

        .messages-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 25px;
}

.messages-header h1 {
    color: #355e3b;
    font-size: 26px;
    margin-bottom: 5px;
}

.messages-header p {
    color: #777;
    font-size: 13px;
}

.home-btn {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 10px 16px;
    background: #355e3b;
    color: #fff;
    text-decoration: none;
    border-radius: 8px;
    font-family: "Poppins", sans-serif;
    font-size: 13px;
    font-weight: 600;
    transition: 0.2s ease;
}

.home-btn:hover {
    background: #2d5032;
    transform: translateY(-1px);
}

    </style>

</head>


<body>


<div class="messages-page">


    <!-- HEADER -->

  

<div class="messages-header">
    <div>
        <h1>Messages</h1>
        <p>Your conversations with buyers and sellers</p>
    </div>

    <a href="../homepage/homepage.php" class="home-btn">
        <i class="fa-solid fa-house"></i>
        Back to Home
    </a>
</div>

    <!-- CONVERSATIONS -->

    <div class="messages-card">


        <?php if (mysqli_num_rows($result) > 0) { ?>


            <?php while ($conversation = mysqli_fetch_assoc($result)) { ?>


                <?php

                $otherUserId =
                    (int) $conversation['other_user_id'];

                $productId =
                    (int) $conversation['product_id'];


                /*
                 * Get user name
                 */

                $userSql = "
                    SELECT name
                    FROM users
                    WHERE id = ?
                ";

                $userStmt =
                    mysqli_prepare($conn, $userSql);

                mysqli_stmt_bind_param(
                    $userStmt,
                    "i",
                    $otherUserId
                );

                mysqli_stmt_execute($userStmt);

                $userResult =
                    mysqli_stmt_get_result($userStmt);

                $otherUser =
                    mysqli_fetch_assoc($userResult);


                /*
                 * Get product
                 */

                $productSql = "
                    SELECT title
                    FROM products
                    WHERE id = ?
                ";

                $productStmt =
                    mysqli_prepare(
                        $conn,
                        $productSql
                    );

                mysqli_stmt_bind_param(
                    $productStmt,
                    "i",
                    $productId
                );

                mysqli_stmt_execute($productStmt);

                $productResult =
                    mysqli_stmt_get_result($productStmt);

                $product =
                    mysqli_fetch_assoc($productResult);


                /*
                 * Get latest message
                 */

                $latestSql = "
                    SELECT message, sent_at
                    FROM messages
                    WHERE id = ?
                ";

                $latestStmt =
                    mysqli_prepare(
                        $conn,
                        $latestSql
                    );

                $latestId =
                    (int) $conversation['latest_message_id'];

                mysqli_stmt_bind_param(
                    $latestStmt,
                    "i",
                    $latestId
                );

                mysqli_stmt_execute($latestStmt);

                $latestResult =
                    mysqli_stmt_get_result($latestStmt);

                $latest =
                    mysqli_fetch_assoc($latestResult);

                ?>


                <a
                    href="chat.php?user=<?php echo $otherUserId; ?>&product=<?php echo $productId; ?>"
                    class="conversation"
                >


                    <!-- USER ICON -->

                    <div class="user-icon">

                        <i class="fa-solid fa-user"></i>

                    </div>


                    <!-- INFORMATION -->

                    <div class="conversation-info">


                        <div class="conversation-top">

                            <strong>

                                <?php

                                echo htmlspecialchars(
                                    $otherUser['name'] ?? 'User'
                                );

                                ?>

                            </strong>


                            <span class="conversation-time">

                                <?php

                                echo date(
                                    "M d, h:i A",
                                    strtotime(
                                        $latest['sent_at']
                                    )
                                );

                                ?>

                            </span>

                        </div>


                        <!-- PRODUCT -->

                        <div class="product-name">

                            <i class="fa-solid fa-box"></i>

                            <?php

                            echo htmlspecialchars(
                                $product['title']
                                ?? 'Product'
                            );

                            ?>

                        </div>


                        <!-- LAST MESSAGE -->

                        <div class="last-message">

                            <?php

                            echo htmlspecialchars(
                                $latest['message']
                                ?? ''
                            );

                            ?>

                        </div>


                    </div>


                    <!-- ARROW -->

                    <div class="conversation-arrow">

                        <i class="fa-solid fa-chevron-right"></i>

                    </div>


                </a>


            <?php } ?>


        <?php } else { ?>


            <div class="empty-messages">

                <i class="fa-regular fa-comments"></i>

                <h3>
                    No messages yet
                </h3>

                <p>
                    Start a conversation with a buyer or seller.
                </p>

            </div>


        <?php } ?>


    </div>


</div>


</body>

</html>

