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
   GET RECEIVER
========================================================= */

$receiver = isset($_GET['user'])
    ? (int) $_GET['user']
    : 0;

$productId = isset($_GET['product'])
    ? (int) $_GET['product']
    : 0;


/* =========================================================
   CHECK RECEIVER
========================================================= */

if ($receiver <= 0 || $receiver === $currentUser) {

    header("Location: messages.php");

    exit();

}


/* =========================================================
   GET OTHER USER
========================================================= */

$userSql = "
    SELECT id, name
    FROM users
    WHERE id = ?
";


$userStmt = mysqli_prepare($conn, $userSql);

mysqli_stmt_bind_param(
    $userStmt,
    "i",
    $receiver
);

mysqli_stmt_execute($userStmt);

$userResult = mysqli_stmt_get_result($userStmt);

$otherUser = mysqli_fetch_assoc($userResult);


if (!$otherUser) {

    header("Location: messages.php");

    exit();

}


/* =========================================================
   SEND MESSAGE
========================================================= */

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $message = trim($_POST['message'] ?? '');

    $postedProduct = isset($_POST['product_id'])
        ? (int) $_POST['product_id']
        : $productId;


    if ($message !== '') {

        $insertSql = "
            INSERT INTO messages
            (
                sender_id,
                receiver_id,
                product_id,
                message
            )
            VALUES (?, ?, ?, ?)
        ";


        $insertStmt = mysqli_prepare(
            $conn,
            $insertSql
        );


        mysqli_stmt_bind_param(
            $insertStmt,
            "iiis",
            $currentUser,
            $receiver,
            $postedProduct,
            $message
        );


        mysqli_stmt_execute($insertStmt);

    }


    header(
        "Location: chat.php?user="
        . $receiver
        . "&product="
        . $postedProduct
    );

    exit();

}


/* =========================================================
   GET PRODUCT
========================================================= */

$product = null;


if ($productId > 0) {

    $productSql = "
        SELECT id, title
        FROM products
        WHERE id = ?
    ";


    $productStmt = mysqli_prepare(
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

}


/* =========================================================
   GET MESSAGES
========================================================= */

/* =========================================================
   GET MESSAGES
========================================================= */

if ($productId > 0) {

    $messageSql = "
        SELECT
            id,
            sender_id,
            receiver_id,
            product_id,
            message,
            sent_at
        FROM messages
        WHERE
            (
                (sender_id = ? AND receiver_id = ?)
                OR
                (sender_id = ? AND receiver_id = ?)
            )
            AND product_id = ?
        ORDER BY sent_at ASC
    ";

    $messageStmt = mysqli_prepare(
        $conn,
        $messageSql
    );

    mysqli_stmt_bind_param(
        $messageStmt,
        "iiiii",
        $currentUser,
        $receiver,
        $receiver,
        $currentUser,
        $productId
    );

} else {

    $messageSql = "
        SELECT
            id,
            sender_id,
            receiver_id,
            product_id,
            message,
            sent_at
        FROM messages
        WHERE
            (
                (sender_id = ? AND receiver_id = ?)
                OR
                (sender_id = ? AND receiver_id = ?)
            )
        ORDER BY sent_at ASC
    ";

    $messageStmt = mysqli_prepare(
        $conn,
        $messageSql
    );

    mysqli_stmt_bind_param(
        $messageStmt,
        "iiii",
        $currentUser,
        $receiver,
        $receiver,
        $currentUser
    );
}

mysqli_stmt_execute($messageStmt);

$messageResult = mysqli_stmt_get_result($messageStmt);
?>
<!DOCTYPE html>

<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>
        Chat | SecondPasal
    </title>


    <!-- Poppins -->

    <link
        href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap"
        rel="stylesheet"
    >


    <!-- Font Awesome -->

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


        /* =================================================
           CHAT CONTAINER
        ================================================= */

        .chat-container {

            width: 750px;

            max-width: calc(100% - 40px);

            height: 650px;

            margin: 35px auto;

            background: #fff;

            border: 1px solid #e2e8e2;

            border-radius: 15px;

            overflow: hidden;

            box-shadow:
                0 8px 25px rgba(0,0,0,.06);

            display: flex;

            flex-direction: column;

        }


        /* =================================================
           CHAT HEADER
        ================================================= */

        .chat-header {

            display: flex;

            align-items: center;

            gap: 12px;

            padding: 15px 20px;

            background: #355e3b;

            color: #fff;

        }


        .back-button {

            color: #fff;

            text-decoration: none;

            font-size: 16px;

            margin-right: 5px;

        }


        .chat-user-icon {

            width: 40px;

            height: 40px;

            display: flex;

            align-items: center;

            justify-content: center;

            background: rgba(255,255,255,.15);

            border-radius: 50%;

        }


        .chat-user-info {

            flex: 1;

        }


        .chat-user-info h2 {

            font-size: 14px;

            font-weight: 600;

        }


        .online-status {

            display: flex;

            align-items: center;

            gap: 5px;

            font-size: 10px;

            color: rgba(255,255,255,.8);

        }


        .online-dot {

            width: 7px;

            height: 7px;

            background: #65d66d;

            border-radius: 50%;

        }


        /* =================================================
           PRODUCT
        ================================================= */

        .chat-product {

            padding: 8px 20px;

            background: #f5f8f5;

            border-bottom: 1px solid #e5eae5;

            color: #355e3b;

            font-size: 10px;

        }


        /* =================================================
           MESSAGES
        ================================================= */

        .messages-area {

            flex: 1;

            padding: 20px;

            overflow-y: auto;

            background: #fafcfa;

        }


        .message-row {

            display: flex;

            margin-bottom: 12px;

        }


        .message-row.sent {

            justify-content: flex-end;

        }


        .message-row.received {

            justify-content: flex-start;

        }


        .message-bubble {

            max-width: 65%;

            padding: 9px 13px;

            border-radius: 12px;

            font-size: 11px;

            line-height: 1.5;

            word-wrap: break-word;

        }


        .sent .message-bubble {

            background: #355e3b;

            color: #fff;

            border-bottom-right-radius: 3px;

        }


        .received .message-bubble {

            background: #fff;

            color: #444;

            border: 1px solid #e3e8e3;

            border-bottom-left-radius: 3px;

        }


        .message-time {

            display: block;

            margin-top: 4px;

            font-size: 8px;

            opacity: .65;

            text-align: right;

        }


        /* =================================================
           EMPTY CHAT
        ================================================= */

        .empty-chat {

            height: 100%;

            display: flex;

            align-items: center;

            justify-content: center;

            flex-direction: column;

            color: #999;

            text-align: center;

        }


        .empty-chat i {

            font-size: 35px;

            color: #355e3b;

            margin-bottom: 10px;

        }


        .empty-chat p {

            font-size: 11px;

        }


        /* =================================================
           MESSAGE FORM
        ================================================= */

        .message-form {

            display: flex;

            gap: 10px;

            padding: 13px 15px;

            background: #fff;

            border-top: 1px solid #e5eae5;

        }


        .message-input {

            flex: 1;

            height: 42px;

            padding: 0 14px;

            border: 1px solid #dce3dc;

            border-radius: 9px;

            outline: none;

            font-family: "Poppins", sans-serif;

            font-size: 11px;

        }


        .message-input:focus {

            border-color: #355e3b;

            box-shadow:
                0 0 0 3px rgba(53,94,59,.08);

        }


        .send-button {

            width: 45px;

            height: 42px;

            border: none;

            border-radius: 9px;

            background: #355e3b;

            color: #fff;

            cursor: pointer;

            font-size: 14px;

        }


        .send-button:hover {

            background: #2d5032;

        }

    </style>

</head>


<body>


<div class="chat-container">


    <!-- =================================================
         HEADER
    ================================================== -->

    <div class="chat-header">


        <a
            href="messages.php"
            class="back-button"
            title="Back to Messages"
        >

            <i class="fa-solid fa-arrow-left"></i>

        </a>


        <div class="chat-user-icon">

            <i class="fa-solid fa-user"></i>

        </div>


        <div class="chat-user-info">

            <h2>

                <?php

                echo htmlspecialchars(
                    $otherUser['name']
                );

                ?>

            </h2>


            <div class="online-status">

                <span class="online-dot"></span>

                Available

            </div>

        </div>


    </div>



    <!-- =================================================
         PRODUCT
    ================================================== -->

    <?php if ($product) { ?>

        <div class="chat-product">

            <i class="fa-solid fa-box"></i>

            Talking about:

            <strong>

                <?php

                echo htmlspecialchars(
                    $product['title']
                );

                ?>

            </strong>

        </div>

    <?php } ?>



    <!-- =================================================
         MESSAGES
    ================================================== -->

    <div
        class="messages-area"
        id="messagesArea"
    >


        <?php if (mysqli_num_rows($messageResult) > 0) { ?>


            <?php while ($row = mysqli_fetch_assoc($messageResult)) { ?>


                <div
                    class="message-row
                    <?php
                    echo (
                        (int)$row['sender_id']
                        === $currentUser
                    )
                        ? 'sent'
                        : 'received';
                    ?>"
                >


                    <div class="message-bubble">


                        <?php

                        echo nl2br(
                            htmlspecialchars(
                                $row['message']
                            )
                        );

                        ?>


                        <span class="message-time">

                            <?php

                            echo date(
                                "h:i A",
                                strtotime(
                                    $row['sent_at']
                                )
                            );

                            ?>

                        </span>


                    </div>


                </div>


            <?php } ?>


        <?php } else { ?>


            <div class="empty-chat">

                <i class="fa-regular fa-comments"></i>

                <p>
                    No messages yet.
                </p>

                <p>
                    Start the conversation!
                </p>

            </div>


        <?php } ?>


    </div>



    <!-- =================================================
         MESSAGE FORM
    ================================================== -->

    <form
        method="POST"
        class="message-form"
    >


        <input
            type="hidden"
            name="product_id"
            value="<?php
                echo $productId;
            ?>"
        >


        <input
            type="text"
            name="message"
            class="message-input"
            placeholder="Type your message..."
            autocomplete="off"
            required
        >


        <button
            type="submit"
            class="send-button"
            title="Send Message"
        >

            <i class="fa-solid fa-paper-plane"></i>

        </button>


    </form>


</div>



<script>

/* Automatically scroll to newest message */

const messagesArea =
    document.getElementById("messagesArea");

if (messagesArea) {

    messagesArea.scrollTop =
        messagesArea.scrollHeight;

}

</script>


</body>

</html>