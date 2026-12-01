import { Form, Head, usePage } from '@inertiajs/react';
import { useTranslation } from 'react-i18next';
import GeneralController from '@/actions/App/Http/Controllers/Settings/GeneralController';
import AppLogoIcon from '@/components/app-logo-icon';
import Heading from '@/components/heading';
import { ImageCropUpload } from '@/components/image-crop-upload';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { edit } from '@/routes/general';

type Props = {
    settings: {
        app_name: string;
        company_name: string | null;
        tagline: string | null;
        support_email: string | null;
        website_url: string | null;
    };
};

export default function General({ settings }: Props) {
    const { logoUrl } = usePage().props;
    const { t } = useTranslation();

    return (
        <>
            <Head title={t('General settings')} />

            <h1 className="sr-only">{t('General settings')}</h1>

            <div className="space-y-6">
                <Heading
                    variant="small"
                    title="General"
                    description="Set the logo, application name and company details"
                />

                <ImageCropUpload
                    preview={
                        <div className="flex size-20 items-center justify-center overflow-hidden rounded-lg border bg-muted">
                            <AppLogoIcon className="size-full object-contain" />
                        </div>
                    }
                    hasImage={logoUrl !== null}
                    uploadUrl={GeneralController.updateLogo.url()}
                    removeUrl={GeneralController.destroyLogo.url()}
                    field="logo"
                    cropShape="rect"
                    output={{
                        size: 512,
                        type: 'image/png',
                        fileName: 'logo.png',
                    }}
                    changeLabel="Change logo"
                    removeLabel="Remove logo"
                    cropTitle="Crop logo"
                    testId="logo"
                />

                <Form
                    {...GeneralController.update.form()}
                    options={{ preserveScroll: true }}
                    className="space-y-6"
                >
                    {({ processing, errors }) => (
                        <>
                            <div className="grid gap-2">
                                <Label htmlFor="app_name">
                                    {t('Application name')}
                                </Label>
                                <Input
                                    id="app_name"
                                    name="app_name"
                                    defaultValue={settings.app_name}
                                    required
                                    maxLength={100}
                                />
                                <InputError message={errors.app_name} />
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="company_name">
                                    {t('Company name')}
                                </Label>
                                <Input
                                    id="company_name"
                                    name="company_name"
                                    defaultValue={settings.company_name ?? ''}
                                    maxLength={100}
                                />
                                <InputError message={errors.company_name} />
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="tagline">{t('Tagline')}</Label>
                                <Input
                                    id="tagline"
                                    name="tagline"
                                    defaultValue={settings.tagline ?? ''}
                                    maxLength={255}
                                />
                                <InputError message={errors.tagline} />
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="support_email">
                                    {t('Support email')}
                                </Label>
                                <Input
                                    id="support_email"
                                    type="email"
                                    name="support_email"
                                    defaultValue={settings.support_email ?? ''}
                                />
                                <InputError message={errors.support_email} />
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="website_url">
                                    {t('Website')}
                                </Label>
                                <Input
                                    id="website_url"
                                    type="url"
                                    name="website_url"
                                    placeholder="https://"
                                    defaultValue={settings.website_url ?? ''}
                                />
                                <InputError message={errors.website_url} />
                            </div>

                            <Button
                                disabled={processing}
                                type="submit"
                                data-test="update-general-button"
                            >
                                {t('Save')}
                            </Button>
                        </>
                    )}
                </Form>
            </div>
        </>
    );
}

General.layout = {
    breadcrumbs: [
        {
            title: 'General settings',
            href: edit(),
        },
    ],
};
