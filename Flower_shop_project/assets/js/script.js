// FloraLux - Interactive JS Scripts
document.addEventListener("DOMContentLoaded", () => {
    console.log("🌸 FloraLux JS Loaded Successfully!");

    // 1. შეტყობინებების (Alerts) ავტომატური დახურვა 4 წამში რბილი ანიმაციით
    const alerts = document.querySelectorAll('.alert');
    alerts.forEach(alert => {
        // დაველოდოთ 4 წამს
        setTimeout(() => {
            alert.style.transition = "opacity 0.6s ease, transform 0.6s ease, margin-bottom 0.6s ease, padding 0.6s ease, height 0.6s ease";
            alert.style.opacity = "0";
            alert.style.transform = "translateY(-10px)";
            
            // გაქრობის ანიმაციის დასრულების შემდეგ წავშალოთ DOM-იდან
            setTimeout(() => {
                alert.remove();
            }, 600);
        }, 4000);
    });

    // 2. ადმინ პანელის სურათის ცოცხალი პრევიუ (თუ ფორმა გვერდზეა)
    const imageInput = document.getElementById('image_url');
    const imagePreview = document.getElementById('flower_image_preview');

    if (imageInput && imagePreview) {
        imageInput.addEventListener('input', () => {
            const val = imageInput.value.trim();
            if (val) {
                // თუ რამე წერია, ვცადოთ ატვირთვა
                if (val.startsWith('http://') || val.startsWith('https://')) {
                    imagePreview.src = val;
                } else {
                    imagePreview.src = "assets/images/" + val;
                }
            } else {
                imagePreview.src = "https://images.unsplash.com/photo-1561181286-d3fee7d55364?auto=format&fit=crop&w=100&q=80";
            }
        });
    }
});
