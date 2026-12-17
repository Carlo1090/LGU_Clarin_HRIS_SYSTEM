import { Head, useForm } from '@inertiajs/react';
import { Button } from '@/components/ui/button';
import WorkspaceHeader from '@/components/workspace-header';

type Role = { id: number; name: string; create: boolean; approve: boolean };

function RolePermissionForm({ role }: { role: Role }) {
    const form = useForm({ create: role.create, approve: role.approve });
    return (
        <form
            className="workspace-panel grid gap-3 p-4"
            onSubmit={(event) => {
                event.preventDefault();
                form.patch('/hris/roles/' + role.id + '/permissions', {
                    preserveScroll: true,
                });
            }}
        >
            <h2 className="font-semibold">{role.name}</h2>
            <label className="flex items-center gap-2 text-sm">
                <input
                    type="checkbox"
                    checked={form.data.create}
                    onChange={(event) =>
                        form.setData('create', event.target.checked)
                    }
                />
                Create travel requests
            </label>
            <label className="flex items-center gap-2 text-sm">
                <input
                    type="checkbox"
                    checked={form.data.approve}
                    onChange={(event) =>
                        form.setData('approve', event.target.checked)
                    }
                />
                Review existing pending travel requests
            </label>
            <Button className="w-fit" disabled={form.processing}>
                Save permissions
            </Button>
        </form>
    );
}

export default function RolePermissions({ roles }: { roles: Role[] }) {
    return (
        <div className="workspace-page space-y-4">
            <Head title="Travel permissions" />
            <WorkspaceHeader
                title="Travel permissions"
                description="New travel requests are approved on filing. Set who can file new requests and review existing pending requests."
            />
            <div className="grid gap-4 md:grid-cols-2">
                {roles.map((role) => (
                    <RolePermissionForm key={role.id} role={role} />
                ))}
            </div>
        </div>
    );
}
