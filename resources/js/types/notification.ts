/** Mirrors the rows of `NotificationController@index`. */
export type AppNotification = {
    id: string;
    /** English text with `{{name}}` placeholders, translated where it is shown. */
    message: string;
    params: Record<string, string>;
    url: string | null;
    createdAt: string;
    isRead: boolean;
};

/** Mirrors the JSON of `AttachmentController@store`. */
export type UploadedFile = {
    id: number;
    name: string;
    size: number;
    mimeType: string;
    url: string;
};
