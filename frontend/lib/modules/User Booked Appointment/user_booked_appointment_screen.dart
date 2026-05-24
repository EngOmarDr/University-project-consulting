import 'package:flutter/material.dart';
import 'package:flutter_bloc/flutter_bloc.dart';

import '../../locator.dart';
import 'cubit/cubit.dart';
import 'cubit/states.dart';

UserBookedCubit cubit = getIt<UserBookedCubit>();

class UserBookedAppointmentScreen extends StatelessWidget {
  const UserBookedAppointmentScreen({super.key});

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(),
      body: BlocBuilder(
        bloc: getIt<UserBookedCubit>()
          ..setDate(context)
          ..getAppointments(),
        builder: (context, state) {
          return state is LoadingState
              ? const Center(
                  child: CircularProgressIndicator(),
                )
              : SingleChildScrollView(
                  child: Padding(
                    padding: const EdgeInsets.all(20.0),
                    child: bookedAppointment(context),
                  ),
                );
        },
      ),
    );
  }
}

Widget bookedAppointment(context) => Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      mainAxisSize: MainAxisSize.max,
      children: [
        Text(
          'booked appointment',
          style: Theme.of(context)
              .textTheme
              .headlineMedium!
              .copyWith(color: Colors.indigo),
        ),
        SizedBox(
          height: cubit.appoiantment.isNotEmpty ? 15 : 150,
        ),
        cubit.appoiantment.isNotEmpty
            ? ListView.builder(
                itemCount: cubit.appoiantment.length,
                shrinkWrap: true,
                physics: const NeverScrollableScrollPhysics(),
                itemBuilder: (context, index) {
                  var ba = cubit.appoiantment[index];
                  return bookedAppointmentItem(ba.day - 1, ba.firstName,
                      ba.lastName, ba.numberOfHours, ba.startTime);
                },
              )
            : const Center(child: Text('No booked appointment yet')),
      ],
    );

Widget bookedAppointmentItem(int day, String firstName, String lastName,
        int numberOfHours, String startHour) =>
    Padding(
      padding: const EdgeInsets.all(8.0),
      child: ListTile(
        contentPadding: const EdgeInsets.symmetric(horizontal: 16, vertical: 8),
        leading: Text(
          cubit.daysMenuItems[day],
        ),
        title: Text('$firstName $lastName'),
        trailing: CircleAvatar(
          child: Text('$numberOfHours h'),
        ),
        subtitle: Text("starting from $startHour"),
        tileColor: Colors.grey[200],
      ),
    );
