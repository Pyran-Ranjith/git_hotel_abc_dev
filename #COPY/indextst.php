<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Test Toggle Buttons</title>
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <div class="container mt-5">
        <div class="row">
            <div class="col-md-6 col-lg-3">
                <h4 class="display-6 fw-normal">Chat with Us</h4>
                <p>Choose how you'd like to connect with us</p>

                <!-- Toggle Buttons -->
                <div class="d-flex gap-2 mb-4">
                    <button type="button" class="btn btn-success flex-fill" id="whatsappBtn">
                        <i class="fab fa-whatsapp"></i> WhatsApp
                    </button>
                    <button type="button" class="btn btn-outline-primary flex-fill" id="messageBtn">
                        <i class="fas fa-envelope"></i> Send Message
                    </button>
                </div>

                <!-- WhatsApp Content -->
                <div id="whatsappContent">
                    <div class="card border-success">
                        <div class="card-body">
                            <h5 class="card-title text-success">
                                <i class="fab fa-whatsapp"></i> Chat with us on WhatsApp
                            </h5>
                            <p class="card-text">Get quick responses and support via WhatsApp.</p>
                            <a href="https://wa.me/1234567890" class="btn btn-success" target="_blank">
                                <i class="fab fa-whatsapp"></i> Start WhatsApp Chat
                            </a>
                        </div>
                    </div>
                </div>

                <!-- Send Message Content -->
                <div id="messageContent" style="display: none;">
                    <div class="card border-primary">
                        <div class="card-body">
                            <h5 class="card-title text-primary">
                                <i class="fas fa-envelope"></i> Send us a Message
                            </h5>
                            <form>
                                <div class="mb-3">
                                    <label class="form-label">Name</label>
                                    <input type="text" class="form-control">
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Email</label>
                                    <input type="email" class="form-control">
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Message</label>
                                    <textarea class="form-control" rows="3"></textarea>
                                </div>
                                <button type="submit" class="btn btn-primary">Send Message</button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        const whatsappBtn = document.getElementById('whatsappBtn');
        const messageBtn = document.getElementById('messageBtn');
        const whatsappContent = document.getElementById('whatsappContent');
        const messageContent = document.getElementById('messageContent');

        whatsappBtn.onclick = function() {
            whatsappContent.style.display = 'block';
            messageContent.style.display = 'none';
            whatsappBtn.className = 'btn btn-success flex-fill';
            messageBtn.className = 'btn btn-outline-primary flex-fill';
        };

        messageBtn.onclick = function() {
            whatsappContent.style.display = 'none';
            messageContent.style.display = 'block';
            messageBtn.className = 'btn btn-primary flex-fill';
            whatsappBtn.className = 'btn btn-outline-success flex-fill';
        };
    </script>
</body>
</html>