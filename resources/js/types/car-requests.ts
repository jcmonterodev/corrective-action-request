export interface CorrectiveAction {
    id?: number;
    correctiveAction: string;
    actionOwner: { id: number; name: string };
    timelineDate?: string;
    status: 'open' | 'in-progress' | 'completed' | 'overdue';
    remarks?: string;
}

export interface CarRequest {
    id: number;
    car_no: string;
    date_issued: string;
    category: string;
    source: 'external' | 'internal';
    customer_supplier?: string;
    contact?: string;
    date_incident: string;
    process_function?: string;
    iso_clause_no?: string;
    classification: string;
    findings: string;
    immediate_action: string;
    root_cause: string;
    status: 'open' | 'in-progress' | 'closed' | 'cancel' | 'escalated';
    corrective_actions: ApiCorrectiveAction[];
    follow_ups: ApiFollowUp[];
}

export interface ApiCorrectiveAction {
    id: number;
    car_request_id: number;
    action: string;
    timeline?: string;
    status: 'open' | 'in-progress' | 'completed' | 'overdue';
    action_owner_id: number;
    action_owner?: Employee; // eager-loaded Employee
    remarks?: string;
}

export interface Employee {
    id: number;
    firstname: string;
    middlename: string;
    lastname: string;
    extension: string;
}


export type ApiFollowUp = {
    id?: number;
    follow_up_date?: string;
    findings: string;
    verified_by: Employee | null; // eager-loaded Employee
    status: 'closed' | 'outstanding';
    set_new_date?: string;
};

export type FollowUp = {
    id?: number;
    followUpDate?: string;
    findings: string;
    verifiedBy: { id: number; name: string; initials: string };  // ← object, not string
    carStatus: 'closed' | 'outstanding';
    newDate?: string;
};