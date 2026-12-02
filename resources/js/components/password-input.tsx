import { Eye, EyeOff } from 'lucide-react';
import type { ComponentProps, Ref } from 'react';
import { useEffect, useRef, useState } from 'react';
import { Input } from '@/components/ui/input';
import { cn } from '@/lib/utils';

export default function PasswordInput({
    className,
    ref,
    revealOnHold = false,
    ...props
}: Omit<ComponentProps<'input'>, 'type'> & {
    ref?: Ref<HTMLInputElement>;
    revealOnHold?: boolean;
}) {
    const [showPassword, setShowPassword] = useState(false);
    const revealTimer = useRef<ReturnType<typeof setTimeout> | null>(null);
    const beginHold = () => {
        if (revealTimer.current !== null || showPassword) return;
        revealTimer.current = setTimeout(() => {
            revealTimer.current = null;
            setShowPassword(true);
        }, 500);
    };
    const endHold = () => {
        if (revealTimer.current !== null) {
            clearTimeout(revealTimer.current);
            revealTimer.current = null;
        }
        setShowPassword(false);
    };

    useEffect(
        () => () => {
            if (revealTimer.current !== null) {
                clearTimeout(revealTimer.current);
            }
        },
        [],
    );

    return (
        <div className="relative">
            <Input
                type={showPassword ? 'text' : 'password'}
                className={cn(className, 'pr-12')}
                ref={ref}
                {...props}
            />
            <button
                type="button"
                onClick={
                    revealOnHold
                        ? undefined
                        : () => setShowPassword((prev) => !prev)
                }
                onPointerDown={revealOnHold ? beginHold : undefined}
                onPointerUp={revealOnHold ? endHold : undefined}
                onPointerLeave={revealOnHold ? endHold : undefined}
                onPointerCancel={revealOnHold ? endHold : undefined}
                onKeyDown={
                    revealOnHold
                        ? (event) => {
                              if (
                                  (event.key === ' ' ||
                                      event.key === 'Enter') &&
                                  !event.repeat
                              ) {
                                  beginHold();
                              }
                          }
                        : undefined
                }
                onKeyUp={
                    revealOnHold
                        ? (event) => {
                              if (event.key === ' ' || event.key === 'Enter') {
                                  endHold();
                              }
                          }
                        : undefined
                }
                onBlur={revealOnHold ? endHold : undefined}
                className="absolute inset-y-0 right-0 flex w-11 items-center justify-center rounded-r-xl px-3 text-muted-foreground hover:text-foreground focus-visible:ring-[3px] focus-visible:ring-ring focus-visible:outline-none"
                aria-label={
                    revealOnHold
                        ? showPassword
                            ? 'Release to hide password'
                            : 'Press and hold to show password'
                        : showPassword
                          ? 'Hide password'
                          : 'Show password'
                }
                aria-pressed={showPassword}
            >
                {revealOnHold ? (
                    showPassword ? (
                        <Eye className="size-4" />
                    ) : (
                        <EyeOff className="size-4" />
                    )
                ) : showPassword ? (
                    <EyeOff className="size-4" />
                ) : (
                    <Eye className="size-4" />
                )}
            </button>
        </div>
    );
}
