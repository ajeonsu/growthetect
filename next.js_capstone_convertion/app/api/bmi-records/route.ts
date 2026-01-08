import { NextRequest, NextResponse } from 'next/server';
import { getSupabaseClient } from '@/lib/db';
import { requireAuth } from '@/lib/auth';
import { calculateBMI, getBMIStatus } from '@/lib/helpers';

// GET - Fetch BMI records
export async function GET(request: NextRequest) {
  try {
    await requireAuth(request);

    const { searchParams } = new URL(request.url);
    const studentId = searchParams.get('student_id');
    const date = searchParams.get('date');
    const search = searchParams.get('search');
    const gender = searchParams.get('gender');
    const grade = searchParams.get('grade');
    const status = searchParams.get('status');

    const supabase = getSupabaseClient();

    let query = supabase
      .from('bmi_records')
      .select(`
        *,
        students (
          first_name,
          middle_name,
          last_name,
          lrn,
          age,
          gender,
          grade_level,
          section,
          parent_guardian,
          contact_number
        )
      `);

    if (studentId) {
      query = query.eq('student_id', studentId);
    } else {
      // For Supabase, we'll get all records and filter for latest per student in code
      // This is less efficient but works with Supabase's query builder
      // Alternatively, you could use a database function/view for better performance
    }

    // Date filtering will be done in code since Supabase doesn't have DATE() function
    // We'll filter after fetching

    if (status) {
      query = query.eq('bmi_status', status);
    }

    query = query.order('measured_at', { ascending: false });

    const { data: allRecords, error } = await query;

    if (error) {
      console.error('Supabase query error:', error);
      return NextResponse.json(
        { success: false, message: 'Error fetching BMI records' },
        { status: 500 }
      );
    }

    // Filter records based on search, gender, grade, date
    let filteredRecords = allRecords || [];

    if (date) {
      filteredRecords = filteredRecords.filter((record: any) => {
        if (!record.measured_at) return false;
        const recordDate = new Date(record.measured_at).toISOString().split('T')[0];
        return recordDate === date;
      });
    }

    if (search) {
      const searchLower = search.toLowerCase();
      filteredRecords = filteredRecords.filter((record: any) => {
        const student = record.students;
        if (!student) return false;
        return (
          student.first_name?.toLowerCase().includes(searchLower) ||
          student.last_name?.toLowerCase().includes(searchLower) ||
          student.lrn?.toLowerCase().includes(searchLower)
        );
      });
    }

    if (gender) {
      filteredRecords = filteredRecords.filter(
        (record: any) => record.students?.gender === gender
      );
    }

    if (grade) {
      filteredRecords = filteredRecords.filter(
        (record: any) => record.students?.grade_level === parseInt(grade)
      );
    }

    // If no studentId specified, get only latest record per student
    if (!studentId) {
      const latestByStudent = new Map();
      filteredRecords.forEach((record: any) => {
        const studentId = record.student_id;
        const existing = latestByStudent.get(studentId);
        if (!existing || new Date(record.measured_at) > new Date(existing.measured_at)) {
          latestByStudent.set(studentId, record);
        }
      });
      filteredRecords = Array.from(latestByStudent.values());
    }

    // Flatten the structure to match the original format
    const records = filteredRecords.map((record: any) => {
      const student = record.students || {};
      return {
        ...record,
        first_name: student.first_name,
        middle_name: student.middle_name,
        last_name: student.last_name,
        lrn: student.lrn,
        age: student.age,
        gender: student.gender,
        grade_level: student.grade_level,
        section: student.section,
        parent_guardian: student.parent_guardian,
        contact_number: student.contact_number,
      };
    });

    return NextResponse.json({
      success: true,
      records,
    });
  } catch (error: any) {
    if (error.message === 'Unauthorized') {
      return NextResponse.json(
        { success: false, message: 'Unauthorized' },
        { status: 401 }
      );
    }
    console.error('Error fetching BMI records:', error);
    return NextResponse.json(
      { success: false, message: 'Error fetching BMI records' },
      { status: 500 }
    );
  }
}

// POST - Create new BMI record
export async function POST(request: NextRequest) {
  try {
    await requireAuth(request);

    const body = await request.formData();
    const studentId = body.get('student_id') as string;
    const weight = parseFloat(body.get('weight') as string);
    const height = parseFloat(body.get('height') as string);
    const source = (body.get('source') as string) || 'manual';

    if (!studentId || !weight || !height) {
      return NextResponse.json(
        { success: false, message: 'Missing required fields' },
        { status: 400 }
      );
    }

    const supabase = getSupabaseClient();

    // Get student age
    const { data: student, error: studentError } = await supabase
      .from('students')
      .select('age')
      .eq('id', studentId)
      .single();

    if (studentError || !student) {
      return NextResponse.json(
        { success: false, message: 'Student not found' },
        { status: 404 }
      );
    }

    const bmi = calculateBMI(weight, height);
    const bmiStatus = getBMIStatus(bmi);

    // Insert BMI record
    const { data: newRecord, error: insertError } = await supabase
      .from('bmi_records')
      .insert([
        {
          student_id: studentId,
          weight: weight,
          height: height,
          bmi: bmi,
          bmi_status: bmiStatus,
          measurement_source: source,
        },
      ])
      .select('id')
      .single();

    if (insertError) {
      console.error('Supabase insert error:', insertError);
      return NextResponse.json(
        { success: false, message: 'Error creating BMI record' },
        { status: 500 }
      );
    }

    return NextResponse.json({
      success: true,
      message: 'BMI recorded successfully',
      bmi,
      status: bmiStatus,
      record_id: newRecord.id,
    });
  } catch (error: any) {
    if (error.message === 'Unauthorized') {
      return NextResponse.json(
        { success: false, message: 'Unauthorized' },
        { status: 401 }
      );
    }
    console.error('Error creating BMI record:', error);
    return NextResponse.json(
      { success: false, message: 'Error creating BMI record' },
      { status: 500 }
    );
  }
}
