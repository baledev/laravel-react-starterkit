export type CropArea = {
    x: number;
    y: number;
    width: number;
    height: number;
};

const OUTPUT_SIZE = 512;

function loadImage(src: string): Promise<HTMLImageElement> {
    return new Promise((resolve, reject) => {
        const image = new Image();

        image.onload = () => resolve(image);
        image.onerror = () => reject(new Error('The image could not be read.'));
        image.src = src;
    });
}

/**
 * Cut the cropped area out of an image and scale it to a square JPEG.
 */
export async function cropImage(src: string, area: CropArea): Promise<File> {
    const image = await loadImage(src);
    const canvas = document.createElement('canvas');

    canvas.width = OUTPUT_SIZE;
    canvas.height = OUTPUT_SIZE;

    const context = canvas.getContext('2d');

    if (!context) {
        throw new Error('The image could not be cropped.');
    }

    context.fillStyle = '#fff';
    context.fillRect(0, 0, OUTPUT_SIZE, OUTPUT_SIZE);
    context.drawImage(
        image,
        area.x,
        area.y,
        area.width,
        area.height,
        0,
        0,
        OUTPUT_SIZE,
        OUTPUT_SIZE,
    );

    const blob = await new Promise<Blob | null>((resolve) =>
        canvas.toBlob(resolve, 'image/jpeg', 0.9),
    );

    if (!blob) {
        throw new Error('The image could not be cropped.');
    }

    return new File([blob], 'avatar.jpg', { type: 'image/jpeg' });
}
