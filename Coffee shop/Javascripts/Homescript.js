let images = document.getElementsByClassName("images-car");
let length = images.length;
let currentslide = 0;

function showslide(num){
    for(let img of images){
        img.classList.remove("active")
    }
    images[num].classList.add("active");
}

function slideimg(n){

    let i = currentslide + n;
    if(i >= length){
        i = 0;
    }
    else if(i < 0){
        i = length - 1;
    }
    currentslide = i;
    showslide(i);
}
