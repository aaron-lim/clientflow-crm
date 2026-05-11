import {
    BadgeDollarSign,
    Activity,
    Boxes,
    Building2,
    ChartColumn,
    CheckSquare,
    Circle,
    Inbox,
    LayoutDashboard,
    Users,
} from 'lucide-vue-next';

export const moduleIcons = {
    activity: Activity,
    'badge-dollar-sign': BadgeDollarSign,
    boxes: Boxes,
    building: Building2,
    'chart-column': ChartColumn,
    'check-square': CheckSquare,
    inbox: Inbox,
    'layout-dashboard': LayoutDashboard,
    users: Users,
};

export function iconFor(icon) {
    return moduleIcons[icon] ?? Circle;
}
