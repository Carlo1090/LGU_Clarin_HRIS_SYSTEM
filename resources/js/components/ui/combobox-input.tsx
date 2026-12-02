import { useId } from 'react';
import { Input } from '@/components/ui/input';

type Props = React.ComponentProps<typeof Input> & {
    options: string[];
};

export default function ComboboxInput({ options, ...props }: Props) {
    const listId = useId();
    const uniqueOptions = [...new Set(options.filter((option) => option !== ''))];

    return (
        <>
            <Input {...props} list={uniqueOptions.length ? listId : undefined} />
            {uniqueOptions.length > 0 && (
                <datalist id={listId}>
                    {uniqueOptions.map((option) => (
                        <option key={option} value={option} />
                    ))}
                </datalist>
            )}
        </>
    );
}
