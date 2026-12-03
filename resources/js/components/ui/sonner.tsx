import './toast.css';
import { CircleCheck, CircleX, LoaderCircle, MessageSquare, TriangleAlert, X } from 'lucide-react';
import { useFlashToast } from '@/hooks/use-flash-toast';
import { useAppearance } from '@/hooks/use-appearance';
import { Toaster as Sonner, type ToasterProps } from 'sonner';

function Toaster({ ...props }: ToasterProps) {
    const { appearance } = useAppearance();

    useFlashToast();

    return (
        <Sonner
            theme={appearance}
            className="toaster group"
            position="top-right"
            closeButton
            toastOptions={{ className: 'hr-toast' }}
            icons={{
                success: <CircleCheck />,
                error: <CircleX />,
                warning: <TriangleAlert />,
                info: <MessageSquare />,
                loading: <LoaderCircle className="animate-spin" />,
                close: <X size={16} aria-hidden="true" />,
            }}
            {...props}
        />
    );
}

export { Toaster };
