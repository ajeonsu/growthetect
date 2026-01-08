import { NextRequest, NextResponse } from 'next/server';
import { getSupabaseClient } from '@/lib/db';
import * as bcrypt from 'bcryptjs';
import { createToken, setAuthCookie } from '@/lib/auth';
import { isValidEmail, validateRequiredFields } from '@/lib/helpers';

export async function POST(request: NextRequest) {
  try {
    const body = await request.formData();
    const firstName = (body.get('first_name') as string)?.trim() || '';
    const middleName = (body.get('middle_name') as string)?.trim() || '';
    const lastName = (body.get('last_name') as string)?.trim() || '';
    const email = (body.get('email') as string)?.trim() || '';
    const password = body.get('password') as string;
    const confirmPassword = body.get('confirm_password') as string;
    const role = body.get('role') as string;

    // Validation
    const requiredFields = ['first_name', 'last_name', 'email', 'password', 'role'];
    const missing = validateRequiredFields(
      {
        first_name: firstName,
        last_name: lastName,
        email,
        password,
        role,
      },
      requiredFields
    );

    if (missing.length > 0) {
      return NextResponse.json(
        { success: false, message: `Missing required fields: ${missing.join(', ')}` },
        { status: 400 }
      );
    }

    if (!isValidEmail(email)) {
      return NextResponse.json(
        { success: false, message: 'Invalid email format' },
        { status: 400 }
      );
    }

    if (password.length < 6) {
      return NextResponse.json(
        { success: false, message: 'Password must be at least 6 characters' },
        { status: 400 }
      );
    }

    if (password !== confirmPassword) {
      return NextResponse.json(
        { success: false, message: 'Passwords do not match' },
        { status: 400 }
      );
    }

    if (!['nutritionist', 'administrator'].includes(role)) {
      return NextResponse.json(
        { success: false, message: 'Invalid role selected' },
        { status: 400 }
      );
    }

    const supabase = getSupabaseClient();

    // Check if email already exists
    const { data: existingUsers, error: checkError } = await supabase
      .from('users')
      .select('id')
      .eq('email', email)
      .limit(1);

    if (checkError) {
      console.error('Supabase query error:', checkError);
      return NextResponse.json(
        { success: false, message: 'An error occurred. Please try again.' },
        { status: 500 }
      );
    }

    if (existingUsers && existingUsers.length > 0) {
      return NextResponse.json(
        { success: false, message: 'Email already registered' },
        { status: 400 }
      );
    }

    // Hash password
    const hashedPassword = await bcrypt.hash(password, 10);

    // Build full name
    const fullName = [firstName, middleName, lastName].filter(Boolean).join(' ');

    // Insert user
    const { data: newUser, error: insertError } = await supabase
      .from('users')
      .insert([
        {
          name: fullName,
          email: email,
          password: hashedPassword,
          role: role,
        },
      ])
      .select('id')
      .single();

    if (insertError) {
      console.error('Supabase insert error:', insertError);
      return NextResponse.json(
        { success: false, message: 'An error occurred. Please try again.' },
        { status: 500 }
      );
    }

    const userId = newUser.id;

      // Create token
      const token = createToken({
        id: userId,
        name: fullName,
        email,
        role: role as 'nutritionist' | 'administrator',
      });

      const response = NextResponse.json({
        success: true,
        message: 'Account created successfully',
        user: {
          id: userId,
          name: fullName,
          email,
          role,
        },
      });

      setAuthCookie(token, response);
      return response;
  } catch (error: any) {
    console.error('Signup error:', error);
    return NextResponse.json(
      { success: false, message: 'An error occurred. Please try again.' },
      { status: 500 }
    );
  }
}
