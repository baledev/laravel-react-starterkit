import { Form } from '@inertiajs/react';
import { IconDownload, IconUpload } from '@tabler/icons-react';
import { useState } from 'react';
import UserImportController from '@/actions/App/Http/Controllers/Admin/UserImportController';
import InputError from '@/components/input-error';
import { Alert, AlertDescription, AlertTitle } from '@/components/ui/alert';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Sheet,
    SheetClose,
    SheetContent,
    SheetDescription,
    SheetFooter,
    SheetHeader,
    SheetTitle,
    SheetTrigger,
} from '@/components/ui/sheet';
import { Spinner } from '@/components/ui/spinner';
import { template } from '@/routes/admin/users/import';
import type { ImportErrorReport } from '@/types';
import { useTranslation } from 'react-i18next';

/** IconDownload the problems of an import as a spreadsheet-friendly CSV. */
function downloadReport(report: ImportErrorReport, header: string[]): void {
    const quote = (value: string | number) =>
        `"${String(value).replaceAll('"', '""')}"`;
    const lines = [
        header.map(quote).join(','),
        ...report.rows.flatMap(({ row, messages }) =>
            messages.map((message) => [row, message].map(quote).join(',')),
        ),
    ];
    const url = URL.createObjectURL(
        new Blob([`﻿${lines.join('\r\n')}`], {
            type: 'text/csv;charset=utf-8',
        }),
    );
    const link = document.createElement('a');

    link.href = url;
    link.download = 'import-errors.csv';
    link.click();
    URL.revokeObjectURL(url);
}

export default function ImportUsersSheet() {
    const { t } = useTranslation();
    const [open, setOpen] = useState(false);
    const [report, setReport] = useState<ImportErrorReport | null>(null);

    return (
        <Sheet
            open={open}
            onOpenChange={(next) => {
                setOpen(next);
                setReport(null);
            }}
        >
            <SheetTrigger render={<Button variant="outline" size="sm" />}>
                <IconUpload />
                {t('Import')}
            </SheetTrigger>
            <SheetContent>
                <SheetHeader>
                    <SheetTitle>{t('Import users')}</SheetTitle>
                    <SheetDescription>
                        {t(
                            'Upload an Excel or CSV file with the columns name, email and role. Accounts are created as pending, and nothing is imported when a row has a problem.',
                        )}
                    </SheetDescription>
                </SheetHeader>

                <Form
                    {...UserImportController.store.form()}
                    options={{ preserveScroll: true }}
                    onSuccess={(page) => {
                        const errors = page.flash.importErrors ?? null;

                        setReport(errors);
                        setOpen(errors !== null);
                    }}
                    className="flex min-h-0 flex-1 flex-col"
                >
                    {({ processing, errors }) => (
                        <>
                            <div className="grid flex-1 auto-rows-min gap-6 overflow-y-auto px-4">
                                <div className="grid gap-2">
                                    <Label htmlFor="file">{t('File')}</Label>
                                    <Input
                                        id="file"
                                        type="file"
                                        name="file"
                                        required
                                        accept=".xlsx,.csv"
                                    />
                                    <InputError message={errors.file} />
                                    <Button
                                        variant="link"
                                        size="sm"
                                        className="justify-start px-0"
                                        render={<a href={template().url} />}
                                    >
                                        <IconDownload />
                                        {t('Download the template')}
                                    </Button>
                                </div>

                                {report && (
                                    <Alert variant="destructive">
                                        <AlertTitle>
                                            {t(
                                                'Nothing was imported. Fix these rows and upload the file again.',
                                            )}
                                        </AlertTitle>
                                        <AlertDescription>
                                            <ul className="mt-2 grid gap-1">
                                                {report.rows.map(
                                                    ({ row, messages }) => (
                                                        <li key={row}>
                                                            <span className="font-medium">
                                                                {t(
                                                                    'Row {{row}}',
                                                                    { row },
                                                                )}
                                                            </span>
                                                            :{' '}
                                                            {messages.join(' ')}
                                                        </li>
                                                    ),
                                                )}
                                            </ul>
                                            {report.total >
                                                report.rows.length && (
                                                <p className="mt-2">
                                                    {t(
                                                        'Only the first {{count}} rows with problems are shown.',
                                                        {
                                                            count: report.rows
                                                                .length,
                                                        },
                                                    )}
                                                </p>
                                            )}
                                            <Button
                                                type="button"
                                                variant="outline"
                                                size="sm"
                                                className="mt-3"
                                                onClick={() =>
                                                    downloadReport(report, [
                                                        t('Row'),
                                                        t('Problem'),
                                                    ])
                                                }
                                            >
                                                <IconDownload />
                                                {t('Download the error report')}
                                            </Button>
                                        </AlertDescription>
                                    </Alert>
                                )}
                            </div>

                            <SheetFooter>
                                <Button
                                    type="submit"
                                    disabled={processing}
                                    data-test="import-users-button"
                                >
                                    {processing && <Spinner />}
                                    {t('Import')}
                                </Button>
                                <SheetClose
                                    render={<Button variant="outline" />}
                                >
                                    {t('Cancel')}
                                </SheetClose>
                            </SheetFooter>
                        </>
                    )}
                </Form>
            </SheetContent>
        </Sheet>
    );
}
