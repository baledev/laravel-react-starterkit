export type CropArea = {
    x: number;
    y: number;
    width: number;
    height: number;
};

export type CropOptions = {
    /** Side of the square output in pixels. */
    size?: number;
    /** `image/png` keeps transparency, `image/jpeg` fills it with white. */
    type?: 'image/jpeg' | 'image/png';
    fileName?: string;
};

function loadImage(src: string): Promise<HTMLImageElement> {
    return new Promise((resolve, reject) => {
        const image = new Image();

        image.onload = () => resolve(image);
        image.onerror = () => reject(new Error('The image could not be read.'));
        image.src = src;
    });
}

/**
 * Cut the cropped area out of an image and scale it to a square.
 */
export async function cropImage(
    src: string,
    area: CropArea,
    {
        size = 512,
        type = 'image/jpeg',
        fileName = type === 'image/png' ? 'image.png' : 'avatar.jpg',
    }: CropOptions = {},
): Promise<File> {
    const image = await loadImage(src);
    const canvas = document.createElement('canvas');

    canvas.width = size;
    canvas.height = size;

    const context = canvas.getContext('2d');

    if (!context) {
        throw new Error('The image could not be cropped.');
    }

    if (type === 'image/jpeg') {
        context.fillStyle = '#fff';
        context.fillRect(0, 0, size, size);
    }

    context.drawImage(
        image,
        area.x,
        area.y,
        area.width,
        area.height,
        0,
        0,
        size,
        size,
    );

    const blob = await new Promise<Blob | null>((resolve) =>
        canvas.toBlob(resolve, type, 0.9),
    );

    if (!blob) {
        throw new Error('The image could not be cropped.');
    }

    return new File([blob], fileName, { type });
}
