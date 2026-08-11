import Form from './Form';
import { FeePlan } from '@/types';

interface EditProps {
    feePlan: FeePlan;
}

export default function Edit({ feePlan }: EditProps) {
    return <Form feePlan={feePlan} mode="edit" />;
}
