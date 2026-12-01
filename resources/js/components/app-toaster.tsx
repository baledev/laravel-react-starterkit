import { Toaster } from '@/components/ui/toast';
import { useFlashToast } from '@/hooks/use-flash-toast';

export function AppToaster() {
    useFlashToast();

    return <Toaster />;
}
