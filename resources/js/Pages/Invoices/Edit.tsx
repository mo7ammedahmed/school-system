import Form from './Form';
import { FeePlan, Semester, Student } from '@/types';

interface EditProps {
    invoice: {
        id: number;
        invoice_number: string;
        student_id: number;
        fee_plan_id?: number | null;
        semester_id?: number | null;
        amount: string;
        due_date?: string | null;
        notes?: string | null;
    };
    students: Student[];
    feePlans: FeePlan[];
    semesters: Semester[];
}

export default function Edit(props: EditProps) {
    return <Form {...props} mode="edit" />;
}
