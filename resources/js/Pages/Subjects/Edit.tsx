import Form from './Form';
import { Subject } from '@/types';

interface EditProps {
    subject: Subject;
}

export default function Edit({ subject }: EditProps) {
    return <Form subject={subject} mode="edit" />;
}
