import { usePage } from '@inertiajs/react';
import type { ImgHTMLAttributes } from 'react';

export default function AppLogoIcon(
    props: ImgHTMLAttributes<HTMLImageElement>,
) {
    const { logoUrl } = usePage().props;

    return <img src={logoUrl ?? '/logo.svg'} alt="" {...props} />;
}
