import { usePage } from '@inertiajs/react';
import ProfileController from '@/actions/App/Http/Controllers/Settings/ProfileController';
import { ImageCropUpload } from '@/components/image-crop-upload';
import { Avatar, AvatarFallback, AvatarImage } from '@/components/ui/avatar';
import { useInitials } from '@/hooks/use-initials';
import type { Auth } from '@/types';

export function ProfilePhotoUpload() {
    const { auth } = usePage<{ auth: Auth }>().props;
    const getInitials = useInitials();

    return (
        <ImageCropUpload
            preview={
                <Avatar className="size-20">
                    <AvatarImage src={auth.user.avatar} alt={auth.user.name} />
                    <AvatarFallback className="bg-neutral-200 text-xl text-black dark:bg-neutral-700 dark:text-white">
                        {getInitials(auth.user.name)}
                    </AvatarFallback>
                </Avatar>
            }
            hasImage={Boolean(auth.user.avatar)}
            uploadUrl={ProfileController.updatePhoto.url()}
            removeUrl={ProfileController.destroyPhoto.url()}
            field="photo"
            cropShape="round"
            changeLabel="Change photo"
            removeLabel="Remove photo"
            cropTitle="Crop photo"
            testId="photo"
        />
    );
}
