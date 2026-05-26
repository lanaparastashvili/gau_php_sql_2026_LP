// FloraLux - Interactive JS Scripts
document.addEventListener("DOMContentLoaded", () => {
    console.log("🌸 FloraLux JS Loaded Successfully!");

    // 1. შეტყობინებების  ავტომატური დახურვა 
    const alerts = document.querySelectorAll('.alert');
    alerts.forEach(alert => {
        // დაველოდოთ 4 წამს
        setTimeout(() => {
            alert.style.transition = "opacity 0.6s ease, transform 0.6s ease, margin-bottom 0.6s ease, padding 0.6s ease, height 0.6s ease";
            alert.style.opacity = "0";
            alert.style.transform = "translateY(-10px)";
            
        
            setTimeout(() => {
                alert.remove();
            }, 600);
        }, 4000);
    });

   
    const imageInput = document.getElementById('image_url');
    const imagePreview = document.getElementById('flower_image_preview');

    if (imageInput && imagePreview) {
        imageInput.addEventListener('input', () => {
            const val = imageInput.value.trim();
            if (val) {
                if (val.startsWith('http://') || val.startsWith('https://')) {
                    imagePreview.src = val;
                } else {
                    imagePreview.src = "assets/images/" + val;
                }
            } else {
            }
        });
    }
});
